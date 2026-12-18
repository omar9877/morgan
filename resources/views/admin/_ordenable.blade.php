{{-- Listas que se reordenan arrastrando o con las flechas: <ul data-ordenable> con <li draggable="true"> y botones data-mover="subir|bajar".
     El orden se envía por los <input> ocultos que van dentro de cada <li>, en el orden en que quedaron. Incluir una sola vez por página. --}}
<style>
    [data-ordenable] { list-style: none; margin: 0; padding: 0; }
    [data-ordenable] > li { cursor: grab; }
    [data-ordenable] > li.arrastrando { opacity: .45; }
</style>
<script>
    (function () {
        document.querySelectorAll('[data-ordenable]').forEach(function (lista) {
            var arrastrado = null;

            lista.addEventListener('click', function (e) {
                var boton = e.target.closest('[data-mover]');
                if (!boton) return;
                var li = boton.closest('li');
                if (boton.dataset.mover === 'subir' && li.previousElementSibling) {
                    lista.insertBefore(li, li.previousElementSibling);
                } else if (boton.dataset.mover === 'bajar' && li.nextElementSibling) {
                    lista.insertBefore(li.nextElementSibling, li);
                }
            });

            lista.addEventListener('dragstart', function (e) {
                arrastrado = e.target.closest('li');
                if (!arrastrado) return;
                arrastrado.classList.add('arrastrando');
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', '');
            });
            lista.addEventListener('dragover', function (e) {
                if (!arrastrado) return;
                e.preventDefault();
                var destino = e.target.closest('li');
                if (!destino || destino === arrastrado || destino.parentNode !== lista) return;
                var caja = destino.getBoundingClientRect();
                var despues = (e.clientY - caja.top) > caja.height / 2;
                lista.insertBefore(arrastrado, despues ? destino.nextElementSibling : destino);
            });
            lista.addEventListener('dragend', function () {
                if (arrastrado) arrastrado.classList.remove('arrastrando');
                arrastrado = null;
            });
        });
    })();
</script>
