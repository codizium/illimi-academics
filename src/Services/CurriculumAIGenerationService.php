<?php

namespace Illimi\Academics\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illimi\Academics\Models\AcademicClass;
use Illimi\Academics\Models\SchemeOfWork;
use Illimi\Academics\Models\Syllabus;
use Illimi\Academics\Models\Subject;

class CurriculumAIGenerationService
{
    public function generateSyllabusDraft(array $input): array
    {
        if ($this->mockEnabled()) {
            return [
                'title' => (string) $input['title'],
                'description' => (string) ($input['description'] ?? ''),
                'content' => "## Overview\nAI mock syllabus content for: {$input['title']}\n\n## Weekly Breakdown\n- Week 1: Introduction\n- Week 2: Core concepts\n- Week 3: Applications\n",
                'objectives' => "- Understand core concepts\n- Apply concepts to examples\n- Demonstrate mastery via assessment",
                'topics' => "- Introduction\n- Key terms\n- Worked examples\n- Revision & assessment",
            ];
        }

        $subject = Subject::query()->with(['classes'])->find($input['subject_id']);
        $class = !empty($input['class_id']) ? AcademicClass::query()->find($input['class_id']) : null;

        $language = $input['language'] ?? 'English';
        $tone = $input['tone'] ?? 'professional';
        $subjectName = $subject?->name ?? 'Subject';
        $className = $class?->name;

        $system = "You are an expert curriculum designer and teacher. Output must be valid JSON only.";

        $user = implode("\n", array_filter([
            "Generate a school syllabus draft.",
            "Language: {$language}",
            "Tone: {$tone}",
            "Subject: {$subjectName}",
            $className ? "Class: {$className}" : null,
            "Title: {$input['title']}",
            !empty($input['description']) ? "Description: {$input['description']}" : null,
            "",
            "Return JSON with EXACT keys: title, description, content, objectives, topics.",
            "- title, description, content, objectives, topics must be strings.",
            "- objectives and topics should be short bullet lists in plain text (one item per line).",
            "- content can be markdown with headings and a suggested week-by-week outline.",
            "Do not include any other keys.",
        ]));

        $data = $this->openAiJson($system, $user);

        $validated = Validator::make($data, [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'objectives' => ['nullable', 'string'],
            'topics' => ['nullable', 'string'],
        ])->validate();

        return [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'content' => $validated['content'] ?? null,
            'objectives' => $validated['objectives'] ?? null,
            'topics' => $validated['topics'] ?? null,
        ];
    }

    public function generateSchemeOfWorkDraft(array $input): array
    {
        if ($this->mockEnabled()) {
            return [
                'week_number' => (int) $input['week_number'],
                'topic' => "Week {$input['week_number']} Topic",
                'sub_topics' => ['Sub-topic 1', 'Sub-topic 2'],
                'learning_objectives' => ['Objective 1', 'Objective 2'],
                'teaching_aids' => ['Whiteboard', 'Textbook'],
                'assessment_methods' => ['Quiz', 'Classwork'],
                'remarks' => '<p>AI mock remarks.</p>',
            ];
        }

        $syllabus = Syllabus::query()->with(['subject'])->find($input['syllabus_id']);
        $class = !empty($input['class_id']) ? AcademicClass::query()->find($input['class_id']) : null;

        $subjectName = $syllabus?->subject?->name ?? 'Subject';
        $syllabusTitle = $syllabus?->title ?? 'Syllabus';
        $tone = $input['tone'] ?? 'professional';
        $week = (int) $input['week_number'];

        $system = "You are an expert teacher writing a weekly scheme of work. Output must be valid JSON only.";

        $user = implode("\n", array_filter([
            "Generate ONE weekly scheme of work entry aligned to this syllabus.",
            "Tone: {$tone}",
            "Subject: {$subjectName}",
            $class?->name ? "Class: {$class->name}" : null,
            "Syllabus title: {$syllabusTitle}",
            !empty($syllabus?->topics) ? "Syllabus topics (raw):\n{$syllabus->topics}" : null,
            !empty($syllabus?->objectives) ? "Syllabus objectives (raw):\n{$syllabus->objectives}" : null,
            !empty($syllabus?->content) ? "Syllabus content (raw):\n{$this->truncate($syllabus->content)}" : null,
            "Week number: {$week}",
            "",
            "Return JSON with EXACT keys: week_number, topic, sub_topics, learning_objectives, teaching_aids, assessment_methods, remarks.",
            "- week_number must be an integer.",
            "- topic must be a string.",
            "- sub_topics, learning_objectives, teaching_aids, assessment_methods must be arrays of strings.",
            "- remarks must be a short HTML string (use <p> and <ul><li>).",
            "Do not include any other keys.",
        ]));

        $data = $this->openAiJson($system, $user);

        $validated = Validator::make($data, [
            'week_number' => ['required', 'integer', 'min:1', 'max:60'],
            'topic' => ['required', 'string', 'max:255'],
            'sub_topics' => ['nullable', 'array'],
            'sub_topics.*' => ['string', 'max:500'],
            'learning_objectives' => ['nullable', 'array'],
            'learning_objectives.*' => ['string', 'max:500'],
            'teaching_aids' => ['nullable', 'array'],
            'teaching_aids.*' => ['string', 'max:500'],
            'assessment_methods' => ['nullable', 'array'],
            'assessment_methods.*' => ['string', 'max:500'],
            'remarks' => ['nullable', 'string'],
        ])->validate();

        return [
            'week_number' => (int) $validated['week_number'],
            'topic' => $validated['topic'],
            'sub_topics' => Arr::wrap($validated['sub_topics'] ?? []),
            'learning_objectives' => Arr::wrap($validated['learning_objectives'] ?? []),
            'teaching_aids' => Arr::wrap($validated['teaching_aids'] ?? []),
            'assessment_methods' => Arr::wrap($validated['assessment_methods'] ?? []),
            'remarks' => $validated['remarks'] ?? null,
        ];
    }

    public function generateLessonPlanDraft(array $input): array
    {
        if ($this->mockEnabled()) {
            return [
                'topic' => 'AI mock lesson topic',
                'learning_outcomes' => ['Outcome 1', 'Outcome 2'],
                'introduction' => '<p>Starter activity.</p>',
                'presentation_steps' => ['Step 1', 'Step 2', 'Step 3'],
                'evaluation' => '<p>Quick assessment.</p>',
                'conclusion' => '<p>Wrap up.</p>',
                'teaching_aids' => ['Whiteboard', 'Projector'],
                'duration_minutes' => (int) ($input['duration_minutes'] ?? 40),
            ];
        }

        $scheme = SchemeOfWork::query()
            ->with(['syllabus.subject', 'academicYear', 'academicTerm', 'classroom'])
            ->find($input['scheme_of_work_id']);

        $tone = $input['tone'] ?? 'professional';
        $date = (string) $input['date'];
        $duration = (int) ($input['duration_minutes'] ?? 40);

        $system = "You are an expert teacher creating a detailed lesson plan. Output must be valid JSON only.";

        $user = implode("\n", array_filter([
            "Generate ONE lesson plan aligned to the scheme of work.",
            "Tone: {$tone}",
            "Date: {$date}",
            "Duration minutes: {$duration}",
            $scheme?->syllabus?->subject?->name ? "Subject: {$scheme->syllabus->subject->name}" : null,
            $scheme?->classroom?->name ? "Class: {$scheme->classroom->name}" : null,
            $scheme?->topic ? "Scheme topic: {$scheme->topic}" : null,
            !empty($scheme?->sub_topics) ? "Scheme sub-topics: ".json_encode($scheme->sub_topics) : null,
            !empty($scheme?->learning_objectives) ? "Scheme learning objectives: ".json_encode($scheme->learning_objectives) : null,
            !empty($scheme?->teaching_aids) ? "Scheme teaching aids: ".json_encode($scheme->teaching_aids) : null,
            !empty($scheme?->assessment_methods) ? "Scheme assessment methods: ".json_encode($scheme->assessment_methods) : null,
            "",
            "Return JSON with EXACT keys: topic, duration_minutes, learning_outcomes, introduction, presentation_steps, evaluation, conclusion, teaching_aids.",
            "- topic must be a string.",
            "- duration_minutes must be an integer.",
            "- learning_outcomes, presentation_steps, teaching_aids must be arrays of strings.",
            "- introduction, evaluation, conclusion must be short HTML strings (use <p> and <ul><li>).",
            "Do not include any other keys.",
        ]));

        $data = $this->openAiJson($system, $user);

        $validated = Validator::make($data, [
            'topic' => ['required', 'string', 'max:255'],
            'duration_minutes' => ['required', 'integer', 'min:10', 'max:240'],
            'learning_outcomes' => ['nullable', 'array'],
            'learning_outcomes.*' => ['string', 'max:500'],
            'introduction' => ['nullable', 'string'],
            'presentation_steps' => ['nullable', 'array'],
            'presentation_steps.*' => ['string', 'max:1000'],
            'evaluation' => ['nullable', 'string'],
            'conclusion' => ['nullable', 'string'],
            'teaching_aids' => ['nullable', 'array'],
            'teaching_aids.*' => ['string', 'max:500'],
        ])->validate();

        return [
            'topic' => $validated['topic'],
            'duration_minutes' => (int) $validated['duration_minutes'],
            'learning_outcomes' => Arr::wrap($validated['learning_outcomes'] ?? []),
            'introduction' => $validated['introduction'] ?? null,
            'presentation_steps' => Arr::wrap($validated['presentation_steps'] ?? []),
            'evaluation' => $validated['evaluation'] ?? null,
            'conclusion' => $validated['conclusion'] ?? null,
            'teaching_aids' => Arr::wrap($validated['teaching_aids'] ?? []),
        ];
    }

    protected function openAiJson(string $system, string $user): array
    {
        $provider = config('illimi-academics.ai.provider', 'openai');
        if ($provider !== 'openai') {
            throw ValidationException::withMessages([
                'provider' => ["Unsupported AI provider: {$provider}."],
            ]);
        }

        $apiKey = config('illimi-academics.ai.openai_key');
        $model = config('illimi-academics.ai.openai_model', 'gpt-4o');
        $baseUrl = rtrim((string) config('illimi-academics.ai.openai_base_url', 'https://api.openai.com'), '/');

        if (! $apiKey) {
            throw ValidationException::withMessages([
                'ai' => ['OpenAI API key is missing. Set ILLIMI_ACADEMICS_OPENAI_API_KEY (or OPENAI_API_KEY).'],
            ]);
        }

        try {
            $response = Http::baseUrl($baseUrl)
                ->withToken($apiKey)
                ->timeout(90)
                ->post('/v1/chat/completions', [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $user],
                    ],
                    'temperature' => 0.4,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if ($response->failed()) {
                $errorMessage = $response->json('error.message')
                    ?? $response->json('message')
                    ?? null;

                $safeBody = $errorMessage ?: mb_substr((string) $response->body(), 0, 500);

                Log::error('OpenAI curriculum generation failed', [
                    'status' => $response->status(),
                    'body' => $safeBody,
                ]);

                throw ValidationException::withMessages([
                    'ai' => [sprintf(
                        'AI request failed (HTTP %s). %s',
                        $response->status(),
                        $errorMessage ? $errorMessage : 'Please try again or check your AI configuration.'
                    )],
                ]);
            }

            $data = $response->json();
            $content = (string) Arr::get($data, 'choices.0.message.content', '{}');
            $decoded = json_decode($content, true);

            if (! is_array($decoded)) {
                throw ValidationException::withMessages([
                    'ai' => ['AI returned invalid JSON. Please try again.'],
                ]);
            }

            return $decoded;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('OpenAI curriculum generation exception: '.$e->getMessage());
            throw ValidationException::withMessages([
                'ai' => ['AI request encountered an error. '.$e->getMessage()],
            ]);
        }
    }

    protected function mockEnabled(): bool
    {
        return (bool) config('illimi-academics.ai.mock', false);
    }

    protected function truncate(?string $text, int $limit = 3500): string
    {
        $text = (string) $text;
        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        return mb_substr($text, 0, $limit).'…';
    }
}
