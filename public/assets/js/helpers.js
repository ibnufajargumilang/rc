const formatCurrency = (n, style = 'currency') => {
    const num = parseFloat(n);
    if (n === null || isNaN(num)) return '-';

    const formatStyle = style === 'currency' ? 'currency' : 'decimal';
    const currencyDisplay = style === 'currency' ? 'IDR' : undefined;

    return new Intl.NumberFormat('id-ID', {
        style: formatStyle,
        currency: currencyDisplay,
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(num);
};

const parseCurrency = (s) => {
    if (!s) return 0;
    const cleanedString = String(s).replace(/[^0-9]/g, '');
    return parseFloat(cleanedString) || 0;
};

const showToast = (icon, title, timer = 3000) => {
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: icon,
        title: title,
        showConfirmButton: false,
        timer: timer,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        }
    });
};