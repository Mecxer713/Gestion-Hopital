import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';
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
                sans: ['Outfit', ...defaultTheme.fontFamily.sans],
                heading: ['"Outfit"', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            
            // Couleurs améliorées
            colors: {
                primary: {
                    25: '#f2f7ff',
                    50: '#ecf3ff',
                    100: '#dde9ff',
                    200: '#c2d6ff',
                    300: '#9cb9ff',
                    400: '#7592ff',
                    500: '#465fff', // TailAdmin brand
                    600: '#3641f5',
                    700: '#2a31d8',
                    800: '#252dae',
                    900: '#262e89',
                    950: '#161950',
                },
                secondary: {
                    25: '#fcfcfd',
                    50: '#f9fafb',
                    100: '#f2f4f7',
                    200: '#e4e7ec',
                    300: '#d0d5dd',
                    400: '#98a2b3',
                    500: '#667085',
                    600: '#475467',
                    700: '#344054',
                    800: '#1d2939',
                    900: '#101828',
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
                    50: '#f0f9ff',
                    500: '#0ea5e9',
                    600: '#0284c7',
                    700: '#0369a1',
                },
            },
            
            // Ombres améliorées
            boxShadow: {
                'soft': '0 4px 20px -2px rgba(0, 0, 0, 0.05)',
                'soft-lg': '0 8px 40px -4px rgba(0, 0, 0, 0.08)',
                'glass': '0 8px 32px 0 rgba(31, 38, 135, 0.07)',
                'card': '0 2px 12px 0 rgba(0, 0, 0, 0.04)',
                'hover': '0 8px 30px -6px rgba(0, 0, 0, 0.12)',
                'button': '0 2px 8px 0 rgba(59, 130, 246, 0.25)',
                'medical': '0 4px 24px -4px rgba(59, 130, 246, 0.15)',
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
                'medical-gradient': 'linear-gradient(135deg, #3b82f6 0%, #1e40af 100%)',
                'soft-gradient': 'linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%)',
            },
        },
    },

    plugins: [
        forms({
            strategy: 'class', // Utilisation avec des classes personnalisées
        }),
        typography,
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