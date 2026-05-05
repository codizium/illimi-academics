# Study Materials (Student)

Student study materials are an aggregated view of:
- Schemes of work for the student's class subjects
- Lesson plans linked to those schemes of work
- All attachments (scheme documents + lesson plan documents)

## API

Endpoint:
- `GET /api/v1/academics/study-materials`

Auth:
- `student`: class is inferred from the logged-in student
- `parent`: must pass `student_id` (must be linked to the parent)
- `admin/teacher/manager/principal/super-admin`: must pass `class_id`

Query params:
- `academic_year_id` (optional)
- `academic_term_id` (optional)
- `subject_id` (optional)
- `syllabus_id` (optional)
- `teacher_id` (optional)
- `include_all` (optional, `1`/`0`)

Defaults (when `include_all` is not set):
- Schemes: only `status=approved`
- Lesson plans: only `status in (ready, completed)`

Response shape:
```json
{
  "class_id": "...",
  "schemes": [
    {
      "id": "...",
      "week_number": 1,
      "topic": "...",
      "attachments": [{ "id": "...", "label": "...", "file_url": "..." }],
      "lesson_plans": [
        {
          "id": "...",
          "date": "YYYY-MM-DD",
          "topic": "...",
          "attachments": [{ "id": "...", "label": "...", "file_url": "..." }]
        }
      ]
    }
  ]
}
```

## UI (edu-portal)

Page:
- `GET /study-materials`

The Student Dashboard includes a `Study Materials` link that opens the page.

