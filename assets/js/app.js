(function () {
    'use strict';

    // Mobile navigation
    var toggle = document.getElementById('navToggle');
    var nav = document.getElementById('mainNav');

    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var open = nav.classList.toggle('open');

            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // Form confirmation
    var dialog = document.getElementById('confirmDialog');

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (form.dataset.confirmed === '1' || !dialog || typeof dialog.showModal !== 'function') {
                if (!dialog || typeof dialog.showModal !== 'function') {
                    if (!window.confirm(form.dataset.confirm)) {
                        ev.preventDefault();
                    }
                }

                return;
            }

            ev.preventDefault();

            document.getElementById('confirmText').textContent = form.dataset.confirm;
            dialog.returnValue = '';

            dialog.addEventListener('close', function onClose() {
                dialog.removeEventListener('close', onClose);

                if (dialog.returnValue === 'ok') {
                    form.dataset.confirmed = '1';
                    form.submit();
                }
            });

            dialog.showModal();
        });
    });

    // Show or hide password
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.dataset.togglePassword);

            if (!input) {
                return;
            }

            input.type = input.type === 'password' ? 'text' : 'password';
            btn.textContent = input.type === 'password' ? 'Show' : 'Hide';
        });
    });

    // Calculate total fuel cost
    var qty = document.getElementById('fuel_quantity_liters');
    var price = document.getElementById('fuel_price_per_liter');
    var total = document.getElementById('total_preview');

    if (qty && price && total) {
        var update = function () {
            var t = parseFloat(qty.value) * parseFloat(price.value);

            total.textContent = isNaN(t)
                ? '₱0.00'
                : '₱' + t.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        };

        qty.addEventListener('input', update);
        price.addEventListener('input', update);

        update();
    }

    // Set the price based on the selected fuel type
    var typeSel = document.getElementById('fuel_type_id');

    if (typeSel && price) {
        var touched = !!price.dataset.keep;

        price.addEventListener('input', function () {
            touched = true;
        });

        var fill = function (force) {
            var opt = typeSel.options[typeSel.selectedIndex];
            var p = opt ? parseFloat(opt.dataset.price) : NaN;

            if (!isNaN(p) && p > 0 && (force || !touched || price.value === '')) {
                price.value = p.toFixed(2);
                price.dispatchEvent(new Event('input'));

                touched = false;
            }
        };

        typeSel.addEventListener('change', function () {
            fill(true);
        });

        if (price.value === '') {
            fill(false);
        }
    }

    // Hide success messages after 5 seconds
    document.querySelectorAll('.alert-success').forEach(function (a) {
        setTimeout(function () {
            a.style.opacity = '0';

            setTimeout(function () {
                a.remove();
            }, 400);
        }, 5000);
    });
})();