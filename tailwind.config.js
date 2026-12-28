import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import aspectRatio from '@tailwindcss/aspect-ratio';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
        './modules/**/*.vue',
        './modules/**/*.blade.php',
        './resources/js/**/*.jsx',
        './app/View/Components/**/*.php',
        './app/Livewire/**/*.php',
        './vendor/filament/**/*.blade.php',
    ],

    theme: {
        extend: {
            // Typographie
            fontFamily: {
                sans: ['"Inter Variable"', ...defaultTheme.fontFamily.sans],
                heading: ['"Montserrat Variable"', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            
            // Couleurs améliorées
            colors: {
                // Charte FAVORIX HEALTH : Medical Blue (primary 500) et Health Teal (accent 500).
                // Le texte blanc se pose sur la nuance 600, plus lisible que la 500.
                primary: {
                    25: '#f4fafd',
                    50: '#e8f4fb',
                    100: '#cfe8f6',
                    200: '#a5d4ee',
                    300: '#6fbae2',
                    400: '#3da1d6',
                    500: '#168acb',
                    600: '#0f74ad',
                    700: '#0e5c8a',
                    800: '#0f4a6e',
                    900: '#113c58',
                    950: '#0b2639',
                },
                accent: {
                    50: '#e9f9f8',
                    100: '#cbf1ee',
                    200: '#9be4df',
                    300: '#62d1ca',
                    400: '#3cc4bd',
                    500: '#24b8b0',
                    600: '#17857f',
                    700: '#146b67',
                    800: '#145653',
                    900: '#144745',
                    950: '#072b2a',
                },
                secondary: {
                    25: '#f9fafc',
                    50: '#f3f6fa',
                    100: '#eaeff5',
                    200: '#e4e7ec',
                    300: '#d0d5dd',
                    400: '#98a2b3',
                    500: '#667085',
                    600: '#475467',
                    700: '#344054',
                    800: '#1d2939',
                    900: '#101827',
                    950: '#0c111d',
                },
                success: {
                    50: '#ecfdf3',
                    100: '#d1fadf',
                    500: '#12b76a',
                    600: '#039855',
                    700: '#027a48',
                },
                warning: {
                    50: '#fffaeb',
                    100: '#fef0c7',
                    500: '#f79009',
                    600: '#dc6803',
                    700: '#b54708',
                },
                danger: {
                    50: '#fef3f2',
                    100: '#fee4e2',
                    500: '#f04438',
                    600: '#d92d20',
                    700: '#b42318',
                },
                info: {
                    50: '#e8f4fb',
                    200: '#a5d4ee',
                    500: '#168acb',
                    600: '#0f74ad',
                    700: '#0e5c8a',
                },
            },
            
            // Ombres améliorées
            boxShadow: {
                'soft': '0 4px 20px -2px rgba(0, 0, 0, 0.05)',
                'soft-lg': '0 8px 40px -4px rgba(0, 0, 0, 0.08)',
                'glass': '0 8px 32px 0 rgba(31, 38, 135, 0.07)',
                'card': '0 2px 12px 0 rgba(0, 0, 0, 0.04)',
                'hover': '0 8px 30px -6px rgba(0, 0, 0, 0.12)',
                'button': '0 2px 8px 0 rgba(22, 138, 203, 0.25)',
                'medical': '0 4px 24px -4px rgba(22, 138, 203, 0.15)',
            },
            
            // Espacement
            spacing: {
                '18': '4.5rem',
                '22': '5.5rem',
                '26': '6.5rem',
                '30': '7.5rem',
                '128': '32rem',
                '144': '36rem',
            },
            
            // Bordures arrondies
            borderRadius: {
                'xl': '1rem',
                '2xl': '1.5rem',
                '3xl': '2rem',
                'medical': '1.25rem',
            },
            
            // Transitions
            transitionDuration: {
                '2000': '2000ms',
            },
            transitionDelay: {
                '400': '400ms',
                '600': '600ms',
            },
            
            // Animation personnalisée
            keyframes: {
                'fade-in': {
                    '0%': { opacity: '0', transform: 'translateY(10px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                'fade-in-up': {
                    '0%': { opacity: '0', transform: 'translateY(20px)' },
                    '100%': { opacity: '1', transform: 'translateY(0)' },
                },
                'scale-in': {
                    '0%': { opacity: '0', transform: 'scale(0.95)' },
                    '100%': { opacity: '1', transform: 'scale(1)' },
                },
                'slide-in': {
                    '0%': { transform: 'translateX(-100%)' },
                    '100%': { transform: 'translateX(0)' },
                },
                'pulse-soft': {
                    '0%, 100%': { opacity: '1' },
                    '50%': { opacity: '0.7' },
                },
                'spin-slow': {
                    '0%': { transform: 'rotate(0deg)' },
                    '100%': { transform: 'rotate(360deg)' },
                },
            },
            animation: {
                'fade-in': 'fade-in 0.5s ease-out',
                'fade-in-up': 'fade-in-up 0.6s ease-out',
                'scale-in': 'scale-in 0.4s ease-out',
                'slide-in': 'slide-in 0.5s ease-out',
                'pulse-soft': 'pulse-soft 2s ease-in-out infinite',
                'spin-slow': 'spin-slow 3s linear infinite',
            },
            
            // Z-index
            zIndex: {
                '60': '60',
                '70': '70',
                '80': '80',
                '90': '90',
                '100': '100',
            },
            
            // Largeur max
            maxWidth: {
                '8xl': '88rem',
                '9xl': '96rem',
                'screen-2xl': '1440px',
            },
            
            // Breakpoints personnalisés
            screens: {
                'xs': '475px',
                ...defaultTheme.screens,
            },
            
            // Opacité
            opacity: {
                '15': '0.15',
                '35': '0.35',
                '85': '0.85',
            },
            
            // Backdrop blur
            backdropBlur: {
                'xs': '2px',
                'medical': '12px',
            },
            
            // Gradient
            backgroundImage: {
                'gradient-radial': 'radial-gradient(var(--tw-gradient-stops))',
                'gradient-conic': 'conic-gradient(from 180deg at 50% 50%, var(--tw-gradient-stops))',
                'medical-gradient': 'linear-gradient(135deg, #168acb 0%, #101827 100%)',
                'soft-gradient': 'linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%)',
            },
        },
    },

    plugins: [
        forms({
            strategy: 'class', // Utilisation avec des classes personnalisées
        }),
        aspectRatio,
        require('@tailwindcss/container-queries'),
        // Plugin personnalisé pour les scrollbars
        function({ addUtilities }) {
            addUtilities({
                '.scrollbar-thin': {
                    'scrollbar-width': 'thin',
                    '&::-webkit-scrollbar': {
                        width: '6px',
                        height: '6px',
                    },
                    '&::-webkit-scrollbar-track': {
                        background: 'transparent',
                    },
                    '&::-webkit-scrollbar-thumb': {
                        background: '#cbd5e1',
                        borderRadius: '8px',
                        '&:hover': {
                            background: '#94a3b8',
                        },
                    },
                },
                '.scrollbar-hidden': {
                    'scrollbar-width': 'none',
                    '&::-webkit-scrollbar': {
                        display: 'none',
                    },
                },
            });
        },
    ],
    
    // Optimisations
    darkMode: 'class', // ou 'media' selon vos besoins
    safelist: [
        // Classes qui doivent toujours être présentes
        'bg-primary-500',
        'bg-primary-600',
        'text-primary-500',
        'text-primary-600',
        'hover:bg-primary-600',
        'hover:text-primary-600',
        'border-primary-500',
        'focus:ring-primary-500',
    ],
};