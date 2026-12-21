@php
    $isAuthPage = request()->routeIs('filament.admin.auth.*');
@endphp

@if ($isAuthPage)
    <div style="display: flex; flex-direction: column; align-items: center; text-align: center; gap: 0.625rem; padding-bottom: 0.25rem;">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="54" height="54" fill="none" style="display: block; flex-shrink: 0;" aria-hidden="true">
            <rect x="13" y="25" width="44" height="31" rx="2" fill="#1E3A5F"/>
            <rect x="9" y="13" width="50" height="12" rx="2" fill="#1E3A5F"/>
            <rect x="10" y="22" width="44" height="31" rx="2" fill="#F5EFE0" stroke="#1E3A5F" stroke-width="3"/>
            <rect x="11.5" y="23.5" width="41" height="4" fill="#D9CEB8"/>
            <rect x="6" y="10" width="50" height="12" rx="2" fill="#2A4D7A" stroke="#1E3A5F" stroke-width="3"/>
            <line x1="9" y1="13.5" x2="53" y2="13.5" stroke="#6B90BD" stroke-width="1.5"/>
            <rect x="23" y="28.5" width="18" height="4.5" rx="2.25" fill="#1E3A5F"/>
            <rect x="17" y="36.5" width="30" height="12" rx="1.5" fill="#CD1F32" stroke="#1E3A5F" stroke-width="2.5"/>
            <rect x="20.5" y="39.5" width="23" height="2.2" fill="#F5EFE0"/>
            <rect x="24" y="43.5" width="16" height="2" fill="#F5EFE0" opacity="0.9"/>
        </svg>

        <div style="display: flex; flex-direction: column; align-items: center; gap: 0.25rem;">
            <span style="font-size: 1.125rem; font-weight: 700; letter-spacing: -0.02em; line-height: 1.2; color: currentColor;">
                Archivo Histórico
            </span>
            <span style="font-size: 0.75rem; font-weight: 500; line-height: 1.25; opacity: 0.72; color: currentColor;">
                Universidad del Valle · Seccional Buenaventura
            </span>
            <span style="display: block; width: 2rem; height: 2px; border-radius: 9999px; background-color: #CD1F32; margin-top: 0.25rem;"></span>
        </div>
    </div>
@else
    <div style="display: inline-flex; align-items: center; gap: 0.625rem; white-space: nowrap;">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="30" height="30" fill="none" style="flex-shrink: 0; display: block;" aria-hidden="true">
            <rect x="13" y="25" width="44" height="31" rx="2" fill="#1E3A5F"/>
            <rect x="9" y="13" width="50" height="12" rx="2" fill="#1E3A5F"/>
            <rect x="10" y="22" width="44" height="31" rx="2" fill="#F5EFE0" stroke="#1E3A5F" stroke-width="3"/>
            <rect x="11.5" y="23.5" width="41" height="4" fill="#D9CEB8"/>
            <rect x="6" y="10" width="50" height="12" rx="2" fill="#2A4D7A" stroke="#1E3A5F" stroke-width="3"/>
            <line x1="9" y1="13.5" x2="53" y2="13.5" stroke="#6B90BD" stroke-width="1.5"/>
            <rect x="23" y="28.5" width="18" height="4.5" rx="2.25" fill="#1E3A5F"/>
            <rect x="17" y="36.5" width="30" height="12" rx="1.5" fill="#CD1F32" stroke="#1E3A5F" stroke-width="2.5"/>
            <rect x="20.5" y="39.5" width="23" height="2.2" fill="#F5EFE0"/>
            <rect x="24" y="43.5" width="16" height="2" fill="#F5EFE0" opacity="0.9"/>
        </svg>

        <div style="display: flex; flex-direction: column; justify-content: center; line-height: 1.15;">
            <span style="font-size: 0.875rem; font-weight: 700; letter-spacing: -0.015em; color: currentColor;">
                Archivo Histórico
            </span>
            <span style="font-size: 0.6875rem; font-weight: 500; opacity: 0.68; color: currentColor;">
                Univalle · Buenaventura
            </span>
        </div>
    </div>
@endif
