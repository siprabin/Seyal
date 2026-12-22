<?php
/**
 * Ask Seyal (the slide-out panel in views/partials/ask_panel.php, script assets/js/ask.js).
 *   ask&a=ask       POST question, answer format (+ earlier question ids of this conversation) → answer as JSON
 *   ask&a=history   the person's own recent questions and answers as JSON
 * How answers are made and kept within the person's access: app/ai.php and app/ai_tools.php.
 * Questions and answers are private: only the person who asked can read them back.
 */
declare(strict_types=1);

ai_require_open();

switch ($action) {
    case 'ask':
        if (!is_post()) {
            abort(405);
        }
        $cfg = ai_active_config();
        if ($cfg === null) {
            json_out(['ok' => false, 'error' => t('Add your own AI key in My Profile to start asking.')], 409);
        }
        $question = trim(preg_replace('/\s+/u', ' ', (string)input('question', '')));
        if ($question === '') {
            json_out(['ok' => false, 'error' => t('Please type a question.')], 422);
        }
        if (mb_strlen($question) > AI_MAX_QUESTION) {
            json_out(['ok' => false, 'error' => t('Please keep the question under :n characters.', ['n' => AI_MAX_QUESTION])], 422);
        }
        $format = in_array(input('format'), AI_FORMATS, true) ? (string)input('format') : 'auto';
        // The daily limit protects the company's AI account; questions on a person's own key do not count.
        if ($cfg['source'] === 'company' && $cfg['limit'] > 0 && ai_used_today(uid()) >= $cfg['limit']) {
            json_out(['ok' => false, 'error' => t('You have reached today\'s limit of :n questions. Please try again tomorrow.', ['n' => $cfg['limit']])], 429);
        }

        // Earlier questions of this conversation (only the person's own) give context for follow-ups.
        $ids = array_slice(array_values(array_filter(array_map('intval', explode(',', (string)input('context', ''))))), -6);
        $history = $ids ? array_map(
            fn($r) => [$r['question'], $r['answer']],
            rows('SELECT question, answer FROM ask_queries WHERE user_id = ? AND answer IS NOT NULL AND id IN (' . in_list($ids) . ') ORDER BY id', array_merge([uid()], $ids))
        ) : [];

        // The AI call can take a while: release the session so the person's other tabs keep working.
        session_write_close();
        @set_time_limit(AI_TIMEOUT * AI_MAX_ROUNDS + 30);
        $started = microtime(true);
        try {
            $res = ai_answer($question, $history, $cfg, $format);
        } catch (Throwable $e) {
            error_log('Ask Seyal: ' . $e);
            $res = ['ok' => false, 'answer' => '', 'error' => 'Unexpected error: ' . $e->getMessage(), 'tools' => [], 'input_tokens' => 0, 'output_tokens' => 0];
        }
        $id = ai_log($question, $format, $res, $cfg, (int)round((microtime(true) - $started) * 1000));
        // The audit log records that a question was asked, never what was asked.
        audit('ask', $id, 'Ask Seyal', 'ask', ($cfg['source'] === 'personal' ? 'Own AI key' : 'Company AI') . ($res['ok'] ? '' : ', failed'));

        if (!$res['ok']) {
            $msg = t('Sorry, the answer could not be prepared. Please try again in a moment.');
            // The details help fix the connection: the person's own key, or the company one for an admin.
            if ($cfg['source'] === 'personal' || can('settings.manage')) {
                $msg .= ' (' . $res['error'] . ')';
            }
            json_out(['ok' => false, 'error' => $msg], 502);
        }
        json_out([
            'ok' => true,
            'id' => $id,
            'html' => ai_markdown_html($res['answer']),
            'remaining' => $cfg['source'] === 'company' && $cfg['limit'] > 0 ? max(0, $cfg['limit'] - ai_used_today(uid())) : null,
        ]);

    case 'history':
        $list = array_reverse(rows('SELECT id, question, answer, created_at FROM ask_queries WHERE user_id = ? AND answer IS NOT NULL ORDER BY id DESC LIMIT 20', [uid()]));
        json_out(['ok' => true, 'items' => array_map(fn($r) => [
            'id' => (int)$r['id'], 'question' => $r['question'], 'html' => ai_markdown_html($r['answer']), 'when' => fmt_datetime($r['created_at']),
        ], $list)]);

    case 'clear':
        // Delete the person's own question history.
        if (!is_post()) {
            abort(405);
        }
        q('DELETE FROM ask_queries WHERE user_id = ?', [uid()]);
        audit('ask', null, 'Ask Seyal', 'clear_history');
        json_out(['ok' => true]);
}
abort(404);
