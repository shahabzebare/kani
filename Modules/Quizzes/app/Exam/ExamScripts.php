<?php

declare(strict_types=1);

namespace Modules\Quizzes\Exam;

/**
 * The Lua scripts of ExamStore. Each runs as one step in Redis, so nothing can happen between its lines, and each asks
 * Redis for the time, so all web servers agree on the deadline.
 *
 * Keys of one attempt:
 *
 * meta   token, state, deadline and allowance (ms), seq, page, nav, form, networks, …
 * ans    position => "seq:json", the newest answer and the number of the save it came with
 * flags  position => 0 or 1
 * dirty  positions that PostgreSQL doesn't have yet
 *
 * Keys of all attempts: exam:dirty, a set of attempts with such positions, and exam:deadlines, attempts by the time
 * when somebody has to look at them.
 *
 * Changes come as groups of four arguments: position, its page, "a" for an answer or "f" for a flag, and the value.
 */
final readonly class ExamScripts
{
    private const string CLOCK = <<<'LUA'
        local time = redis.call('TIME')
        local now = time[1] * 1000 + math.floor(time[2] / 1000)
        local function whole(number) return string.format('%.0f', number) end
    LUA;

    /**
     * Writes changes into the attempt. "seq" is a string: Lua would print a large number as 1.7e+12.
     */
    private const string APPLY = <<<'LUA'
        local function apply(from, seq, nav, current)
            local changed = 0
            for i = from, #ARGV, 4 do
                local position, page, kind, value = ARGV[i], tonumber(ARGV[i + 1]), ARGV[i + 2], ARGV[i + 3]
                if nav ~= 'sequential' or page >= current then
                    if kind == 'a' then
                        redis.call('HSET', KEYS[2], position, seq .. ':' .. value)
                    else
                        redis.call('HSET', KEYS[3], position, value)
                    end
                    redis.call('SADD', KEYS[4], position)
                    changed = changed + 1
                end
            end
            return changed
        end
    LUA;

    /**
     * KEYS meta ans flags dirty exam:dirty exam:deadlines
     * ARGV id, score or "", number of meta arguments, meta fields…, number of answer arguments, answers…, flags…
     *
     * Puts an attempt into Redis, unless it is there already.
     */
    public const string LOAD = <<<'LUA'
        if redis.call('EXISTS', KEYS[1]) == 1 then return 0 end
        redis.call('DEL', KEYS[2], KEYS[3], KEYS[4])
        local at = 3
        for _, key in ipairs({KEYS[1], KEYS[2], KEYS[3]}) do
            local count = tonumber(ARGV[at])
            for i = at + 1, at + count, 2 do redis.call('HSET', key, ARGV[i], ARGV[i + 1]) end
            at = at + count + 1
        end
        if ARGV[2] ~= '' then redis.call('ZADD', KEYS[6], ARGV[2], ARGV[1]) end
        return 1
    LUA;

    /**
     * KEYS meta   ARGV token, whether this is a new page and not a repair
     *
     * Saves of a new page get higher numbers than those of every page before it, on any device.
     */
    public const string OPEN = self::CLOCK.<<<'LUA'

        local meta = redis.call('HMGET', KEYS[1], 'state', 'seq', 'page')
        if not meta[1] then return {'missing'} end
        local seq = tonumber(meta[2])
        if ARGV[2] == '1' then seq = math.max(seq + 1, now) end
        redis.call('HSET', KEYS[1], 'token', ARGV[1], 'seq', whole(seq))
        return {meta[1], whole(seq), whole(now), meta[3]}
    LUA;

    /**
     * KEYS as LOAD   ARGV token, id, seq, base, full, page, changes…
     *
     * "base" is the last save this page knows to be stored. When Redis has less than that, it lost something, and asks
     * the page for everything it has.
     */
    public const string SAVE = self::CLOCK.self::APPLY.<<<'LUA'

        local meta = redis.call('HMGET', KEYS[1], 'token', 'state', 'deadline', 'allowance', 'seq', 'page', 'nav', 'pace')
        if not meta[1] then return {'missing'} end
        if meta[1] ~= ARGV[1] then return {'stale'} end
        local deadline, stored, current = tonumber(meta[3]), tonumber(meta[5]), tonumber(meta[6])
        local page = tonumber(ARGV[6])
        local function reply(status) return {status, whole(stored), whole(now), whole(deadline), current} end
        if meta[2] ~= 'in_progress' then return reply('closed') end
        if deadline > 0 and now > deadline + tonumber(meta[4]) then return reply('late') end
        local pace = math.max(tonumber(meta[8] or 0), now) + 500
        if pace > now + 3000 then return reply('slow') end
        redis.call('HSET', KEYS[1], 'pace', whole(pace))
        if ARGV[5] == '0' and stored < tonumber(ARGV[4]) then return reply('resync') end
        if #ARGV == 6 and page == current then return reply('ok') end
        if tonumber(ARGV[3]) <= stored then return reply('duplicate') end
        apply(7, ARGV[3], meta[7], current)
        if meta[7] ~= 'sequential' or page == current + 1 then current = page end
        stored = tonumber(ARGV[3])
        redis.call('HSET', KEYS[1], 'seq', ARGV[3], 'page', current, 'saved', whole(now))
        redis.call('SADD', KEYS[5], ARGV[2])
        return reply('ok')
    LUA;

    /**
     * KEYS as LOAD   ARGV token or "" for the system, id, by, seq, changes…
     *
     * Ends an attempt for the student. From here on no answer changes, and what PostgreSQL doesn't have yet is
     * returned. If nobody finishes the job, the attempt comes up again in exam:deadlines.
     */
    public const string CLOSE = self::CLOCK.self::APPLY.<<<'LUA'

        local meta = redis.call('HMGET', KEYS[1], 'token', 'state', 'deadline', 'allowance', 'seq', 'page', 'nav', 'closed_at', 'closed_by', 'received_at')
        if not meta[1] then return {'missing'} end
        if ARGV[1] ~= '' and meta[1] ~= ARGV[1] then return {'stale'} end
        if meta[2] == 'submitted' then return {'done'} end
        local late = 0
        if meta[2] == 'in_progress' then
            local deadline, by, at = tonumber(meta[3]), ARGV[3], now
            local limit = deadline + tonumber(meta[4])
            if deadline > 0 then
                if ARGV[1] ~= '' and now > limit then late, by = 1, 'deadline' end
                if now > deadline then at = deadline end
            end
            if ARGV[1] == '' and by == 'deadline' and (deadline == 0 or now <= limit) then
                if deadline == 0 then redis.call('ZREM', KEYS[6], ARGV[2]) else redis.call('ZADD', KEYS[6], limit, ARGV[2]) end
                return {'early'}
            end
            if late == 0 and #ARGV > 4 then
                apply(5, ARGV[4], meta[7], tonumber(meta[6]))
                if tonumber(ARGV[4]) > tonumber(meta[5]) then meta[5] = ARGV[4] end
            end
            meta[8], meta[9], meta[10] = whole(at), by, whole(now)
            redis.call('HSET', KEYS[1], 'state', 'closing', 'seq', meta[5], 'closed_at', meta[8], 'closed_by', by, 'received_at', meta[10])
        end
        redis.call('ZADD', KEYS[6], now + 30000, ARGV[2])
        local result = {'closing', meta[8], meta[9], meta[10], meta[5], tonumber(meta[6]), late}
        for _, position in ipairs(redis.call('SMEMBERS', KEYS[4])) do
            result[#result + 1] = position
            result[#result + 1] = redis.call('HGET', KEYS[2], position) or ''
            result[#result + 1] = redis.call('HGET', KEYS[3], position) or ''
        end
        return result
    LUA;

    /**
     * KEYS as LOAD   ARGV id, seconds to keep it for pages that are still open
     *
     * PostgreSQL has everything.
     */
    public const string FINISH = <<<'LUA'
        redis.call('DEL', KEYS[4])
        redis.call('SREM', KEYS[5], ARGV[1])
        redis.call('ZREM', KEYS[6], ARGV[1])
        if redis.call('EXISTS', KEYS[1]) == 1 then
            redis.call('HSET', KEYS[1], 'state', 'submitted')
            for i = 1, 3 do redis.call('EXPIRE', KEYS[i], ARGV[2]) end
        end
        return 1
    LUA;

    /**
     * KEYS meta ans flags dirty of each attempt
     *
     * Reads what PostgreSQL doesn't have. It stays marked until SETTLE, because the transaction can still fail.
     */
    public const string SNAPSHOT = <<<'LUA'
        local all = {}
        for i = 1, #KEYS, 4 do
            local meta = redis.call('HMGET', KEYS[i], 'seq', 'page', 'saved')
            local one = {meta[1] or '', meta[2] or '', meta[3] or ''}
            if meta[1] then
                for _, position in ipairs(redis.call('SMEMBERS', KEYS[i + 3])) do
                    one[#one + 1] = position
                    one[#one + 1] = redis.call('HGET', KEYS[i + 1], position) or ''
                    one[#one + 1] = redis.call('HGET', KEYS[i + 2], position) or ''
                end
            end
            all[#all + 1] = one
        end
        return all
    LUA;

    /**
     * KEYS meta ans flags dirty exam:dirty   ARGV id, seq, then position, answer and flag as SNAPSHOT returned them
     *
     * PostgreSQL has these now. What changed in the meantime stays marked.
     */
    public const string SETTLE = <<<'LUA'
        for i = 3, #ARGV, 3 do
            local answer = redis.call('HGET', KEYS[2], ARGV[i]) or ''
            local flag = redis.call('HGET', KEYS[3], ARGV[i]) or ''
            if answer == ARGV[i + 1] and flag == ARGV[i + 2] then redis.call('SREM', KEYS[4], ARGV[i]) end
        end
        if (redis.call('HGET', KEYS[1], 'seq') or ARGV[2]) == ARGV[2] then redis.call('SREM', KEYS[5], ARGV[1]) end
        return 1
    LUA;

    /**
     * KEYS exam:deadlines   ARGV how many
     *
     * Takes attempts whose time has come. They come up again in 30 seconds, in case this worker stops.
     */
    public const string DUE = self::CLOCK.<<<'LUA'

        local ids = redis.call('ZRANGEBYSCORE', KEYS[1], '-inf', now, 'LIMIT', 0, ARGV[1])
        for _, id in ipairs(ids) do redis.call('ZADD', KEYS[1], now + 30000, id) end
        return ids
    LUA;

    /**
     * KEYS meta exam:deadlines   ARGV id, deadline or 0, allowance, networks
     */
    public const string RESCHEDULE = <<<'LUA'
        if redis.call('HGET', KEYS[1], 'state') ~= 'in_progress' then return 0 end
        redis.call('HSET', KEYS[1], 'deadline', ARGV[2], 'allowance', ARGV[3], 'networks', ARGV[4])
        if ARGV[2] == '0' then
            redis.call('ZREM', KEYS[2], ARGV[1])
        else
            redis.call('ZADD', KEYS[2], ARGV[2] + ARGV[3], ARGV[1])
        end
        return 1
    LUA;
}
