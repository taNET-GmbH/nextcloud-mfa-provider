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
</div>
