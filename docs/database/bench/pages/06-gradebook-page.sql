-- every cell of a whole class (about 67 students, 8 columns), plus totals
\set c random(1, 9000)
select e.* from grade_items g join grade_entries e on e.grade_item_id=g.id where g.course_id=:c and g.deleted_at is null;
select user_id, category_id, running_points, final_points, official_percent from grade_results where course_id=:c and audience='staff';
