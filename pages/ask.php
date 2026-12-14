<?php
/**
 * Ask AI (the slide-out panel in views/partials/ask_panel.php, script assets/js/ask.js).
 *   ask&a=ask       POST question (+ earlier question ids of this conversation) → answer as JSON
 *   ask&a=history   the person's recent questions and answers as JSON
 * How answers are made and kept within the person's access: app/ai.php and app/ai_tools.php.
 */
declare(strict_types=1);

ai_require_use();

switch ($action) {
    case 'ask':
        if (!is_post()) {
            abort(405);
        }
        $question = trim(preg_replace('/\s+/u', ' ', (string)input('question', '')));
        if ($question === '') {
            json_out(['ok' => false, 'error' => t('Please type a question.')], 422);
        }
        if (mb_strlen($question) > AI_MAX_QUESTION) {
            json_out(['ok' => false, 'error' => t('Please keep the question under :n characters.', ['n' => AI_MAX_QUESTION])], 422);
        }
        $cfg = ai_config();
        if ($cfg['limit'] > 0 && ai_used_today(uid()) >= $cfg['limit']) {
            json_out(['ok' => false, 'error' => t('You have reached today\'s limit of :n questions. Please try again tomorrow.', ['n' => $cfg['limit']])], 429);
        }

        // Earlier questions of this conversation (only the person's own) give context for follow-ups.
        $ids = array_slice(array_values(array_filter(array_map('intval', explode(',', (string)input('context', ''))))), -6);
        $history = $ids ? array_map(
            fn($r) => [$r['question'], $r['answer']],
            rows('SELECT question, answer FROM ai_queries WHERE user_id = ? AND answer IS NOT NULL AND id IN (' . in_list($ids) . ') ORDER BY id', array_merge([uid()], $ids))
        ) : [];

        // The AI call can take a while: release the session so the person's other tabs keep working.
        session_write_close();
        @set_time_limit(AI_TIMEOUT * AI_MAX_ROUNDS + 30);
        $started = microtime(true);
        try {
            $res = ai_answer($question, $history, $cfg);
        } catch (Throwable $e) {
            error_log('Ask AI: ' . $e);
            $res = ['ok' => false, 'answer' => '', 'error' => 'Unexpected error: ' . $e->getMessage(), 'tools' => [], 'input_tokens' => 0, 'output_tokens' => 0];
        }
        $id = ai_log($question, $res, $cfg, (int)round((microtime(true) - $started) * 1000));
        audit('ai', $id, mb_strimwidth($question, 0, 120, '…'), 'ask', $res['ok'] ? null : 'Failed');

        if (!$res['ok']) {
            $msg = t('Sorry, the answer could not be prepared. Please try again in a moment.');
            if (can('settings.manage')) {
                $msg .= ' (' . $res['error'] . ')'; // the details help an admin fix the settings
            }
            json_out(['ok' => false, 'error' => $msg], 502);
        }
        json_out([
            'ok' => true,
            'id' => $id,
            'html' => ai_markdown_html($res['answer']),
            'remaining' => $cfg['limit'] > 0 ? max(0, $cfg['limit'] - ai_used_today(uid())) : null,
        ]);

    case 'history':
        $list = array_reverse(rows('SELECT id, question, answer, created_at FROM ai_queries WHERE user_id = ? AND answer IS NOT NULL ORDER BY id DESC LIMIT 20', [uid()]));
        json_out(['ok' => true, 'items' => array_map(fn($r) => [
            'id' => (int)$r['id'], 'question' => $r['question'], 'html' => ai_markdown_html($r['answer']), 'when' => fmt_datetime($r['created_at']),
        ], $list)]);
}
abort(404);
