(function () {
    // Los formularios se buscan por el id que tienen en formulario.php.
    const filterForm = document.querySelector('#filter-form');
    const profileForm = document.querySelector('#profile-form');

    // El mensaje queda junto al campo y aria-invalid indica el error a un lector de pantalla.
    function showError(id, message, controls = []) {
        const output = document.getElementById(id);
        if (output) {
            output.textContent = message;
        }
        for (const control of controls) {
            control.setAttribute('aria-invalid', 'true');
        }
    }

    function clearError(id, controls = []) {
        const output = document.getElementById(id);
        if (output) {
            output.textContent = '';
        }
        for (const control of controls) {
            control.removeAttribute('aria-invalid');
        }
    }

    // Explorador. Los filtros correctos se envían a procesar.php.
    if (filterForm) {
        // Cada código que devuelve PHP indica dónde están el mensaje y sus campos.
        const filterErrors = {
            sexo: ['error-sexo', 'input[name="sexo[]"]'],
            grupo_edad: ['error-grupo-edad', 'input[name="grupo_edad[]"]'],
            estrato: ['error-estrato', 'input[name="estrato[]"]'],
            categoria_imc: ['error-categoria-imc', 'input[name="categoria_imc[]"]'],
            actividad: ['error-actividad', '#actividad-min, #actividad-max'],
            sedentarismo: ['error-sedentarismo', '#sedentarismo-min, #sedentarismo-max'],
            alimento: ['error-alimento', '#grupo-alimento, #alimento'],
            frecuencia_minima: ['error-frecuencia', '#frecuencia-minima'],
            diagnostico: ['error-diagnostico', '#diagnostico'],
            metodo: ['error-general', '']
        };
        const serverError = filterForm.dataset.serverError;
        const serverErrorConfig = filterErrors[serverError];
        if (serverErrorConfig) {
            const [errorId, selector] = serverErrorConfig;
            const controls = selector ? filterForm.querySelectorAll(selector) : [];
            const mensaje = document.getElementById(errorId).textContent;
            showError(errorId, mensaje || 'Revisa el campo indicado e inténtalo de nuevo.', controls);
            if (controls.length > 0) {
                controls[0].focus();
            }
        }

        function clearFilterErrors() {
            for (const [errorId, selector] of Object.values(filterErrors)) {
                const controls = selector ? filterForm.querySelectorAll(selector) : [];
                clearError(errorId, controls);
            }
        }

        filterForm.addEventListener('submit', function (event) {
            clearFilterErrors();
            let firstInvalid = null;
            function fail(id, message, controls) {
                showError(id, message, controls);
                if (firstInvalid === null) {
                    firstInvalid = controls[0];
                }
            }

            // Los límites coinciden con los del formulario y la validación de PHP.
            const ranges = [
                {
                    min: document.getElementById('actividad-min'),
                    max: document.getElementById('actividad-max'),
                    limit: 10080,
                    error: 'error-actividad',
                    label: 'actividad física (0 a 10080 minutos por semana)'
                },
                {
                    min: document.getElementById('sedentarismo-min'),
                    max: document.getElementById('sedentarismo-max'),
                    limit: 24,
                    error: 'error-sedentarismo',
                    label: 'tiempo sentado (0 a 24 horas)'
                }
            ];
            for (const { min, max, limit, error, label } of ranges) {
                const controls = [min, max];
                let invalidNumber = null;
                for (const control of controls) {
                    if (control.value === '') {
                        continue;
                    }

                    const valor = Number(control.value);
                    if (!control.validity.valid || !Number.isFinite(valor) || valor > limit) {
                        invalidNumber = control;
                        break;
                    }
                }
                if (invalidNumber) {
                    fail(error, `Introduce un valor de ${label}.`, [invalidNumber]);
                } else if (min.value !== '' && max.value !== '' && Number(min.value) > Number(max.value)) {
                    fail(error, 'El valor Desde no puede ser mayor que Hasta.', controls);
                }
            }

            // El grupo, el alimento y los días de consumo forman un solo filtro.
            const group = document.getElementById('grupo-alimento');
            const food = document.getElementById('alimento');
            const frequency = document.getElementById('frecuencia-minima');
            const hasGroup = group.value.trim() !== '';
            const hasFood = food.value.trim() !== '';
            const hasFrequency = frequency.value !== '';
            if (hasGroup !== hasFood) {
                fail('error-alimento', 'Completa el grupo y el alimento, o deja ambos vacíos.', [group, food]);
            } else if (hasFrequency && !hasFood) {
                fail('error-alimento', 'Selecciona un grupo y un alimento para aplicar la frecuencia.', [group, food]);
            } else if (hasFood && !hasFrequency) {
                fail('error-frecuencia', 'Indica la frecuencia mínima de 0 a 7 días.', [frequency]);
            } else if (hasFrequency && (!frequency.validity.valid || !Number.isInteger(Number(frequency.value)))) {
                fail('error-frecuencia', 'La frecuencia mínima debe ser un número entero de 0 a 7 días.', [frequency]);
            }

            // Solo se cancela el envío si algún campo necesita corregirse.
            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.focus();
            }
        });

        filterForm.addEventListener('input', function (event) {
            const target = event.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }
            const errorId = {
                'actividad-min': 'error-actividad',
                'actividad-max': 'error-actividad',
                'sedentarismo-min': 'error-sedentarismo',
                'sedentarismo-max': 'error-sedentarismo',
                'grupo-alimento': 'error-alimento',
                alimento: 'error-alimento',
                'frecuencia-minima': 'error-frecuencia'
            }[target.id];
            if (errorId) {
                clearError(errorId, [target]);
            }
        });

        filterForm.addEventListener('reset', function () {
            window.setTimeout(clearFilterErrors, 0);
        });
    }

    // Mi perfil. El navegador calcula el IMC a partir del peso y la estatura.
    if (profileForm) {
        const profileFields = [
            { input: document.getElementById('perfil-sexo'), error: 'error-perfil-sexo' },
            { input: document.getElementById('perfil-edad'), error: 'error-perfil-edad' },
            { input: document.getElementById('perfil-peso'), error: 'error-perfil-peso' },
            { input: document.getElementById('perfil-estatura'), error: 'error-perfil-estatura' }
        ];
        const bmiOutput = document.getElementById('imc-valor');
        const categoryOutput = document.getElementById('imc-clasificacion');
        const statusOutput = document.getElementById('profile-status');

        function clearProfileResult(changed = false) {
            bmiOutput.textContent = 'No disponible';
            categoryOutput.textContent = 'Clasificación: No disponible';
            statusOutput.textContent = changed ? 'Los datos cambiaron; vuelve a calcular.' : '';
        }

        function clearProfileErrors() {
            for (const field of profileFields) {
                clearError(field.error, [field.input]);
            }
        }

        profileForm.addEventListener('submit', function (event) {
            // preventDefault mantiene los datos del perfil en esta página.
            event.preventDefault();
            clearProfileErrors();
            clearProfileResult();
            let firstInvalid = null;
            function fail(field, message) {
                showError(field.error, message, [field.input]);
                if (firstInvalid === null) {
                    firstInvalid = field.input;
                }
            }
            const [sex, age, weight, height] = profileFields;

            if (!['H', 'M'].includes(sex.input.value)) {
                fail(sex, 'Selecciona una opción.');
            }

            const ageValue = Number(age.input.value);
            if (age.input.value === '' || !Number.isInteger(ageValue) || ageValue < 20) {
                fail(age, 'Introduce una edad entera de 20 años o más.');
            }

            const weightValue = Number(weight.input.value);
            if (weight.input.value === '' || !Number.isFinite(weightValue) || weightValue <= 0) {
                fail(weight, 'Introduce un peso válido mayor que cero.');
            }

            const heightValue = Number(height.input.value);
            if (height.input.value === '' || !Number.isFinite(heightValue) || heightValue <= 0) {
                fail(height, 'Introduce una estatura válida mayor que cero.');
            }

            if (firstInvalid) {
                firstInvalid.focus();
                return;
            }

            // IMC = peso en kg dividido entre la estatura en metros al cuadrado.
            const heightInMeters = heightValue / 100;
            const bmi = weightValue / (heightInMeters * heightInMeters);
            if (!Number.isFinite(bmi)) {
                fail(height, 'Revisa la estatura introducida.');
                height.input.focus();
                return;
            }

            let category = 'Obesidad';
            if (bmi < 18.5) {
                category = 'Bajo peso';
            } else if (bmi < 25) {
                category = 'Peso normal';
            } else if (bmi < 30) {
                category = 'Sobrepeso';
            }

            bmiOutput.textContent = `${bmi.toFixed(1)} kg/m²`;
            categoryOutput.textContent = `Clasificación: ${category}`;
            statusOutput.textContent = 'La referencia del grupo permanece no disponible hasta validar los datos.';
        });

        // Si se cambia un dato, el cálculo anterior deja de corresponder al perfil.
        function actualizarPerfil(event) {
            for (const field of profileFields) {
                if (field.input === event.target) {
                    clearError(field.error, [field.input]);
                    clearProfileResult(true);
                    return;
                }
            }
        }

        profileForm.addEventListener('input', actualizarPerfil);
        profileForm.addEventListener('change', actualizarPerfil);

        profileForm.addEventListener('reset', function () {
            window.setTimeout(function () {
                clearProfileErrors();
                clearProfileResult();
            }, 0);
        });
    }
})();
