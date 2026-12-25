<script>
    (() => {
        const getFormControl = (target) => {
            if (target instanceof HTMLInputElement || target instanceof HTMLSelectElement || target instanceof HTMLTextAreaElement) {
                return target;
            }

            return null;
        };

        const getValidationMessage = (field) => {
            const validity = field.validity;

            if (validity.valueMissing) {
                if (field instanceof HTMLInputElement && ['checkbox', 'radio'].includes(field.type)) {
                    return 'Silakan pilih opsi ini.';
                }

                if (field instanceof HTMLSelectElement) {
                    return 'Silakan pilih salah satu opsi.';
                }

                const label = field.labels?.[0]?.textContent.trim().replace(/\s+/g, ' ');

                return label ? `Kolom ${label} wajib diisi.` : 'Kolom ini wajib diisi.';
            }

            if (validity.typeMismatch) {
                if (field instanceof HTMLInputElement && field.type === 'email') {
                    return 'Masukkan alamat email dengan format yang benar.';
                }

                if (field instanceof HTMLInputElement && field.type === 'url') {
                    return 'Masukkan alamat URL dengan format yang benar.';
                }

                return 'Format isian tidak sesuai.';
            }

            if (validity.patternMismatch) {
                return 'Format isian tidak sesuai.';
            }

            if (validity.tooShort) {
                return `Masukkan setidaknya ${field.minLength} karakter.`;
            }

            if (validity.tooLong) {
                return `Batasi isian hingga ${field.maxLength} karakter.`;
            }

            if (validity.rangeUnderflow) {
                return `Nilai tidak boleh kurang dari ${field.min}.`;
            }

            if (validity.rangeOverflow) {
                return `Nilai tidak boleh lebih dari ${field.max}.`;
            }

            if (validity.stepMismatch) {
                return `Masukkan nilai sesuai kelipatan ${field.step}.`;
            }

            if (validity.badInput) {
                return 'Masukkan angka yang valid.';
            }

            return 'Periksa kembali isian ini.';
        };

        document.addEventListener('invalid', (event) => {
            const field = getFormControl(event.target);

            if (!field || field.validity.customError) {
                return;
            }

            field.setCustomValidity(getValidationMessage(field));
        }, true);

        const clearValidationMessage = (event) => {
            const field = getFormControl(event.target);

            if (field) {
                field.setCustomValidity('');
            }
        };

        document.addEventListener('input', clearValidationMessage);
        document.addEventListener('change', clearValidationMessage);
    })();
</script>
