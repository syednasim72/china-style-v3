module.exports = {
  content: ['./**/*.php', './assets/js/*.js'],
  theme: {
    extend: {
      colors: {
        ivory: '#F8F6F2', softwhite: '#FFFFFF', charcoal: '#1F1F1F', taupe: '#9A8F84',
        beige: '#EFE9E1', bronze: '#B68B72', bronzeDark: '#9A7058',
        brand: '#F5A524', brandDark: '#D97706', cream: '#FFF2DF',
      },
      fontFamily: {
        sans: ['Inter', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'sans-serif'],
        editorial: ['Poppins', 'Inter', 'system-ui', 'sans-serif'],
        serif: ['Poppins', 'Inter', 'system-ui', 'sans-serif'],
      },
      letterSpacing: { editorial: '0.12em', widest2: '0.2em' },
    },
  },
};
