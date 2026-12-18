{{-- Botón flotante de WhatsApp. Solo aparece si se configuró en Admin > Ajustes. --}}
@php $whatsappUrl = isset($ajuste) ? $ajuste->whatsappUrl() : null; @endphp
@if ($whatsappUrl)
    <style>
        .whatsapp-float {
            position: fixed;
            right: 12px;
            bottom: 75px; /* encima del botón de "subir" de la plantilla */
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: #25D366;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .25);
            z-index: 1000;
            transition: transform .2s ease, background-color .2s ease;
        }

        .whatsapp-float:hover,
        .whatsapp-float:focus {
            background: #1ebe5b;
            color: #fff;
            transform: scale(1.08);
        }

        .whatsapp-float::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 2px solid #25D366;
            animation: whatsapp-pulso 2s ease-out infinite;
        }

        @keyframes whatsapp-pulso {
            0% { transform: scale(1); opacity: .7; }
            100% { transform: scale(1.6); opacity: 0; }
        }

        @media (prefers-reduced-motion: reduce) {
            .whatsapp-float::after { animation: none; }
            .whatsapp-float { transition: none; }
        }
    </style>

    <a href="{{ $whatsappUrl }}" class="whatsapp-float" target="_blank" rel="noopener noreferrer"
        aria-label="Escríbenos por WhatsApp" title="Escríbenos por WhatsApp">
        <i class="bi bi-whatsapp"></i>
    </a>
@endif
