{{-- Reglas de teléfono por país y script de validación (se incluye una vez por página) --}}
<script>window.STRIKE_UBI = @json(\App\Support\Ubicaciones::paraJs());</script>
<script src="{{ asset('assets/js/strike-validaciones.js') }}?v=1"></script>
