\set u random(1001, 21000)
select r.course_id, r.official_percent, r.letter_band_id, r.is_pass from grade_results r join grade_categories k on k.id=r.category_id and k.parent_id is null where r.user_id=:u and r.audience='student';
