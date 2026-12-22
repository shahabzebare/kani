\set d random(2, 11)
select c.id, c.code, c.title from org_units u join courses c on c.org_unit_id=u.id where u.path <@ (select path from org_units where id=:d) and c.term_id=6 and c.deleted_at is null order by c.title, c.id limit 50;
