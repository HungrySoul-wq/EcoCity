document.addEventListener('DOMContentLoaded', () => {
    // Progressive phone formatter +7 (7XX) XXX-XX-XX
    document.querySelectorAll('input[data-phone-mask]').forEach((input) => {
        input.addEventListener('input', () => {
            let digits = input.value.replace(/\D/g, '');
            if (!digits) {
                input.value = '';
                return;
            }
            if (digits.startsWith('8')) {
                digits = '7' + digits.slice(1);
            } else if (!digits.startsWith('7')) {
                digits = '7' + digits;
            }
            digits = digits.slice(0, 11);
            let res = '+7';
            if (digits.length > 1) res += ' (' + digits.slice(1, 4);
            if (digits.length >= 4) res += ') ';
            if (digits.length > 4) res += digits.slice(4, 7);
            if (digits.length > 7) res += '-' + digits.slice(7, 9);
            if (digits.length > 9) res += '-' + digits.slice(9, 11);
            input.value = res;
        });
    });

    // Toggle team name field on volunteer application form
    const formatRadios = document.querySelectorAll('input[name="participation_format"]');
    const teamGroup = document.getElementById('volunteer-team-group');
    if (formatRadios.length && teamGroup) {
        const syncTeamField = () => {
            const selected = document.querySelector('input[name="participation_format"]:checked');
            teamGroup.style.display = selected && selected.value === 'team' ? 'flex' : 'none';
        };
        formatRadios.forEach((r) => r.addEventListener('change', syncTeamField));
        syncTeamField();
    }

    // Confirm forms marked with data-confirm
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const msg = form.getAttribute('data-confirm');
            if (msg && !window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });
});
