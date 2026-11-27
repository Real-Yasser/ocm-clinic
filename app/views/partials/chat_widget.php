<?php
// Floating patient chat widget. Included from layout.php on every page.
// All visible strings are localized here via cb_t(); the JS reads them
// from window.OCM_CHAT (a <script> block, so ar_translate leaves it alone).
$cbStrings = [
    'title' => cb_t('OCM Assistant', 'مساعد OCM'),
    'subtitle' => cb_t('Ask about doctors, booking and visits', 'اسأل عن الأطباء والحجز والمواعيد'),
    'welcome' => cb_t('Hello! I can help you find a doctor, check the earliest free appointments, or explain how booking works. How can I help?',
        'أهلاً! أقدر أساعدك تلاقي طبيب، أو تشوف أقرب المواعيد المتاحة، أو أشرح لك كيف تحجز. كيف بقدر أساعدك؟'),
    'disclaimer' => cb_t('Automated assistant — no medical advice or diagnoses.', 'مساعد آلي — لا يقدم نصائح طبية أو تشخيصاً.'),
    'placeholder' => cb_t('Type your question…', 'اكتب سؤالك…'),
    'send' => cb_t('Send', 'أرسل'),
    'open' => cb_t('Chat with us', 'تحدث معنا'),
    'close' => cb_t('Close chat', 'إغلاق المحادثة'),
    'error' => cb_t('Something went wrong. Please try again.', 'حدث خطأ. حاول مرة أخرى.'),
    'typing' => cb_t('Typing…', 'يكتب…'),
    'chips' => cb_chips_default(),
];
?>
<script>
window.OCM_CHAT = <?= json_encode([
    'url' => url('/api/assistant'),
    'csrf' => csrf_token(),
    'strings' => $cbStrings,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>
<button type="button" class="chat-launcher" id="chatLauncher" aria-label="<?= h($cbStrings['open']) ?>" aria-expanded="false">
  <svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true" focusable="false">
    <path d="M12 3C6.9 3 3 6.6 3 11.2c0 2.5 1.3 4.7 3.3 6.2-.1 1.2-.7 2.6-1.7 3.6 1.9-.1 3.6-.9 4.7-1.8.8.2 1.7.3 2.7.3 5.1 0 9-3.6 9-8.2S17.1 3 12 3Z" fill="currentColor"/>
    <circle cx="8.4" cy="11.2" r="1.2" fill="var(--surface)"/>
    <circle cx="12" cy="11.2" r="1.2" fill="var(--surface)"/>
    <circle cx="15.6" cy="11.2" r="1.2" fill="var(--surface)"/>
  </svg>
</button>
<div class="chat-panel" id="chatPanel" role="dialog" aria-label="<?= h($cbStrings['title']) ?>" hidden>
  <div class="chat-head">
    <div class="chat-head-text">
      <strong><?= h($cbStrings['title']) ?></strong>
      <span class="chat-sub"><?= h($cbStrings['subtitle']) ?></span>
    </div>
    <button type="button" class="chat-close" id="chatClose" aria-label="<?= h($cbStrings['close']) ?>">
      <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M5 5l14 14M19 5L5 19" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" fill="none"/></svg>
    </button>
  </div>
  <div class="chat-body" id="chatBody" aria-live="polite"></div>
  <div class="chat-chips" id="chatChips"></div>
  <div class="chat-disclaimer"><?= h($cbStrings['disclaimer']) ?></div>
  <form class="chat-form" id="chatForm" autocomplete="off">
    <input type="text" id="chatInput" maxlength="500" placeholder="<?= h($cbStrings['placeholder']) ?>" aria-label="<?= h($cbStrings['placeholder']) ?>">
    <button type="submit" class="chat-send" aria-label="<?= h($cbStrings['send']) ?>">
      <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M4 12 20 4l-4.5 8L20 20 4 12Z" fill="currentColor" transform="rotate(0 12 12)"/></svg>
    </button>
  </form>
</div>
