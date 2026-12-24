\set u random(1001, 21000)
select id, type_key, params, link_route, link_params, created_at, read_at from notifications where user_id=:u order by id desc limit 21;
