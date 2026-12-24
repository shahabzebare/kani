\set n random(1, 699)
select id, given_name, father_name, student_number from users where name_search like '%given' || :n || ' father%' and status='active' order by given_name, id limit 25;
