<?php

declare(strict_types=1);

?>
<div id="mfa-challenge" class="section">
    <h2>MFA Challenge</h2>
    <p>Bitte geben Sie den erhaltenen Bestätigungscode ein.</p>
    <form method="POST" action="">
        <input type="text" name="challenge" id="challenge" placeholder="Code" autocomplete="off" autofocus required />
        <button type="submit" class="primary">Bestätigen</button>
    </form>
    <?php if (!empty($_['throttled'])): ?>
    <p class="warning">Ein neuer Code kann nur alle <?php p($_['cooldown']); ?> Sekunden angefordert werden. Bitte warten Sie einen Moment.</p>
    <?php endif; ?>
    <form method="GET" action="">
        <input type="hidden" name="resend" value="1" />
        <?php if (!empty($_['redirectUrl'])): ?>
        <input type="hidden" name="redirect_url" value="<?php p($_['redirectUrl']); ?>" />
        <?php endif; ?>
        <button type="submit">Neuen Code anfordern</button>
    </form>
</div>
