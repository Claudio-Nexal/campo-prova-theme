module.exports = {
    content: [
      "./*.php",
      "./views/**/*blade.php",
      "./js/**/*.jsx",
      "./js/**/*.js",
      "./css/**/*.css",
    ],
    safelist: [
      
    ],
    theme: {
      extend: {
        fontFamily: {
          'opensans': ['OpenSans', 'sans-serif'],
          'leabo': ['Leabo', 'sans-serif'],
        },
        colors: {
          darkblue: {
            DEFAULT: '#16243D',
            500: '#16243D', // Principale
          },
          lightblue: {
            DEFAULT: '#0C75BB',
            500: '#0C75BB', // Principale
          },
          blue: {
            DEFAULT: '#4693D0',
            500: '#4693D0', // Principale
          },
          secondary: {
            DEFAULT: '#131313',
            50: '#6F6F6F',
            100: '#656565',
            200: '#505050',
            300: '#3C3C3C',
            400: '#272727',
            500: '#131313', // Assicurati che sia definito correttamente
            600: '#131313', // Cambia questi da #000000 se necessario
            700: '#131313',
            800: '#131313',
            900: '#131313',
            950: '#131313'
          },
          white: {
            DEFAULT: '#FEFEFE',
            500: '#FEFEFE',
          },
          lightgray: {
            DEFAULT: '#F8F8F8',
            500: '#F8F8F8',
          }
        },
        aspectRatio: {
          '16/9': '16 / 9',
          '21/9': '21 / 9',
          '4/3': '4 / 3',
        },
        width: {
          '1/2': '50%',
          '2/3': '66.666667%',
          '1/3': '33.333333%',
          '1/4': '25%',
          '3/4': '75%',
          '4/5': '80%',
        },
        height: {
          '1/2': '50%',
          '2/3': '66.666667%',
        },
      },
      container: {
        padding: {
          DEFAULT: '1rem',
          sm: '2rem',
          lg: '4rem',
          xl: '5rem',
          '2xl': '17rem',
        },
      },
    },
    plugins: [
      function ({ addBase, theme }) {
        const colors = theme('colors');
        const cssVars = Object.entries(colors)
            .map(([key, value]) => {
                if (typeof value === 'string') {
                    return `--tw-color-${key}: ${value};`;
                }
                if (typeof value === 'object') {
                    return Object.entries(value)
                        .map(([subKey, subValue]) => `--tw-color-${key}-${subKey}: ${subValue};`)
                        .join('\n');
                }
            })
            .join('\n');
  
        addBase({
            ':root': {
                ...Object.fromEntries(
                    Object.entries(colors).map(([key, value]) =>
                        typeof value === 'string'
                            ? [`--tw-color-${key}`, value]
                            : Object.entries(value).map(([k, v]) => [`--tw-color-${key}-${k}`, v])
                    )
                ),
                '--tw-color-primary': colors.primary,
            },
        });
      },
    ],
  };
  
  
  