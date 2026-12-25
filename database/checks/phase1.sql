-- Read-only. Run after: php artisan migrate:fresh --seed
-- Every line must say OK.
SELECT 'MySQL 8.0.19 or newer' AS check_name, VERSION() AS found,
       IF(VERSION() NOT LIKE '%Maria%' AND CAST(SUBSTRING_INDEX(VERSION(), '.', 1) AS UNSIGNED) >= 8, 'OK', 'FAIL') AS result
UNION ALL SELECT 'CHECK constraints are on', COUNT(*), IF(COUNT(*) = 7, 'OK', 'FAIL')
  FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND constraint_type = 'CHECK' AND enforced = 'YES'
UNION ALL SELECT 'SQI items', COUNT(*), IF(COUNT(*) = 12, 'OK', 'FAIL') FROM survey_items WHERE scale = 'sqi'
UNION ALL SELECT 'turnover items, outside SQI', COUNT(*), IF(COUNT(*) = 2, 'OK', 'FAIL') FROM survey_items WHERE scale = 'turnover'
UNION ALL SELECT 'employees', COUNT(*), IF(COUNT(*) = 21, 'OK', 'FAIL') FROM users WHERE role = 'employee'
UNION ALL SELECT 'consented', COUNT(*), IF(COUNT(*) = 20, 'OK', 'FAIL') FROM participants
UNION ALL SELECT 'answers from the control team', COUNT(*), IF(COUNT(*) = 0, 'OK', 'FAIL')
  FROM pulse_responses r JOIN participants p ON p.id = r.participant_id JOIN teams t ON t.id = p.team_id WHERE t.study_group = 'control'
UNION ALL SELECT 'surveys with a missing answer', COUNT(*), IF(COUNT(*) = 0, 'OK', 'FAIL')
  FROM surveys s WHERE (SELECT COUNT(*) FROM survey_answers a WHERE a.survey_id = s.id) <> (SELECT COUNT(*) FROM survey_items)
UNION ALL SELECT 'week 4 has 7 answers (hidden)', COUNT(*), IF(COUNT(*) = 7, 'OK', 'FAIL') FROM pulse_responses WHERE week_number = 4
UNION ALL SELECT 'week 5 has 8 answers (shown)', COUNT(*), IF(COUNT(*) = 8, 'OK', 'FAIL') FROM pulse_responses WHERE week_number = 5
UNION ALL SELECT 'columns that tie a comment to a person', COUNT(*), IF(COUNT(*) = 0, 'OK', 'FAIL')
  FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'pulse_comments'
   AND column_name IN ('user_id', 'participant_id', 'created_at', 'submitted_at');

-- What the team report of phase 3 will show. Weeks 4 and 6 must be missing here.
SELECT r.week_number AS week, COUNT(*) AS people, ROUND(AVG(r.energy), 2) AS energy, ROUND(AVG(r.workload), 2) AS workload,
       ROUND(AVG(r.communication), 2) AS communication, ROUND(AVG(r.feeling), 2) AS feeling,
       ROUND(AVG((r.energy + (6 - r.workload) + r.communication + r.feeling) / 4), 2) AS state,
       ROUND(AVG(6 - (r.energy + (6 - r.workload) + r.communication + r.feeling) / 4), 2) AS risk
  FROM pulse_responses r GROUP BY r.week_number HAVING COUNT(*) >= 8 ORDER BY r.week_number;
