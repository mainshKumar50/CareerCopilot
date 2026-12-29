@php($pwaPlacement = $placement ?? 'floating')
<details class="pwa-install pwa-install--{{ $pwaPlacement }}" data-pwa-install data-pwa-placement="{{ $pwaPlacement }}" hidden>
    <summary>Install CareerPilot</summary>
    <div class="pwa-install__content">
        <p data-pwa-install-message>Install CareerPilot for quick, app-like access.</p>
        <button type="button" data-pwa-install-button hidden>Install app</button>
    </div>
</details>
