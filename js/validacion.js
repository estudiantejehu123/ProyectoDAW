(() => {
    const filterForm = document.querySelector('#filter-form');
    const profileForm = document.querySelector('#profile-form');

    function showError(id, message, controls = []) {
        const output = document.getElementById(id);
        if (output) {
            output.textContent = message;
        }
        controls.forEach((control) => control.setAttribute('aria-invalid', 'true'));
    }

    function clearError(id, controls = []) {
        const output = document.getElementById(id);
        if (output) {
            output.textContent = '';
        }
        controls.forEach((control) => control.removeAttribute('aria-invalid'));
    }

    if (filterForm) {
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
            const controls = selector ? [...filterForm.querySelectorAll(selector)] : [];
            if (!document.getElementById(errorId)?.textContent) {
                showError(errorId, 'Revisa el campo indicado e inténtalo de nuevo.', controls);
            } else {
                controls.forEach((control) => control.setAttribute('aria-invalid', 'true'));
            }
            controls[0]?.focus();
        }

        const clearFilterErrors = () => {
            Object.values(filterErrors).forEach(([errorId, selector]) => {
                const controls = selector ? [...filterForm.querySelectorAll(selector)] : [];
                clearError(errorId, controls);
            });
        };

        filterForm.addEventListener('submit', (event) => {
            clearFilterErrors();
            let firstInvalid = null;
            const fail = (id, message, controls) => {
                showError(id, message, controls);
                firstInvalid ??= controls[0] ?? null;
            };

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
            ranges.forEach(({ min, max, limit, error, label }) => {
                const controls = [min, max];
                const invalidNumber = controls.find((control) =>
                    control.value !== '' &&
                    (!control.validity.valid ||
                        !Number.isFinite(Number(control.value)) ||
                        Number(control.value) > limit)
                );
                if (invalidNumber) {
                    fail(error, `Introduce un valor de ${label}.`, [invalidNumber]);
                } else if (min.value !== '' && max.value !== '' && Number(min.value) > Number(max.value)) {
                    fail(error, 'El valor Desde no puede ser mayor que Hasta.', controls);
                }
            });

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

            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.focus();
            }
        });

        filterForm.addEventListener('input', (event) => {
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

        filterForm.addEventListener('reset', () => {
            window.setTimeout(clearFilterErrors, 0);
        });
    }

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

        const clearProfileResult = (changed = false) => {
            bmiOutput.textContent = 'No disponible';
            categoryOutput.textContent = 'Clasificación: No disponible';
            statusOutput.textContent = changed ? 'Los datos cambiaron; vuelve a calcular.' : '';
        };

        const clearProfileErrors = () => {
            profileFields.forEach(({ input, error }) => clearError(error, [input]));
        };

        profileForm.addEventListener('submit', (event) => {
            event.preventDefault();
            clearProfileErrors();
            clearProfileResult();
            let firstInvalid = null;
            const fail = (field, message) => {
                showError(field.error, message, [field.input]);
                firstInvalid ??= field.input;
            };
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

        profileForm.addEventListener('input', (event) => {
            const field = profileFields.find(({ input }) => input === event.target);
            if (field) {
                clearError(field.error, [field.input]);
                clearProfileResult(true);
            }
        });

        profileForm.addEventListener('change', (event) => {
            const field = profileFields.find(({ input }) => input === event.target);
            if (field) {
                clearError(field.error, [field.input]);
                clearProfileResult(true);
            }
        });

        profileForm.addEventListener('reset', () => {
            window.setTimeout(() => {
                clearProfileErrors();
                clearProfileResult();
            }, 0);
        });
    }
})();
