import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                bg: {
                    primary: 'var(--bg-primary)',
                    secondary: 'var(--bg-secondary)',
                    card: 'var(--bg-card)',
                    tertiary: 'var(--bg-tertiary)',
                },
                accent: {
                    DEFAULT: 'var(--accent-primary)',
                    danger: 'var(--accent-danger)',
                    success: 'var(--accent-success)',
                },
                'text-primary': 'var(--text-primary)',
                'text-secondary': 'var(--text-secondary)',
                'text-muted': 'var(--text-muted)',
            },
            fontFamily: {
                display: ['var(--font-display)', 'sans-serif'],
                body: ['var(--font-body)', 'sans-serif'],
                mono: ['var(--font-mono)', 'monospace'],
            },
            borderRadius: {
                card: '16px',
            },
            boxShadow: {
                card: 'var(--shadow-card)',
            },
        },
    },
    plugins: [forms],
};
