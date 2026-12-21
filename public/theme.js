try {
    if (localStorage.getItem('sanad-theme') === 'dark') document.documentElement.dataset.theme = 'dark';
} catch { /* Default to light when storage is unavailable. */ }
