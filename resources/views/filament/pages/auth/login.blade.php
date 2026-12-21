<x-filament-panels::page.simple>
    <div style="display: flex; flex-direction: column; align-items: center; text-align: center; gap: 0.625rem; margin-bottom: 0.75rem;">
        <img
            src="{{ asset('images/brand/archivo-historico-light.svg') }}"
            alt="Archivo Histórico"
            width="54"
            height="54"
            class="fi-logo fi-logo-light"
            style="height: 3.375rem; width: auto;"
        />
        <img
            src="{{ asset('images/brand/archivo-historico-dark.svg') }}"
            alt="Archivo Histórico"
            width="54"
            height="54"
            class="fi-logo fi-logo-dark"
            style="height: 3.375rem; width: auto;"
        />

        <div style="display: flex; flex-direction: column; align-items: center; gap: 0.25rem;">
            <h1 style="margin: 0; font-size: 1.25rem; font-weight: 700; letter-spacing: -0.02em; line-height: 1.2; color: currentColor;">
                Archivo Histórico
            </h1>
            <p style="margin: 0; font-size: 0.8125rem; font-weight: 500; line-height: 1.3; opacity: 0.72; color: currentColor;">
                Universidad del Valle · Seccional Buenaventura
            </p>
            <span style="display: block; width: 2.25rem; height: 2px; border-radius: 9999px; background-color: #CD1F32; margin-top: 0.25rem;"></span>
        </div>
    </div>

    {{ $this->content }}
</x-filament-panels::page.simple>
