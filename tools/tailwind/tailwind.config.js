module.exports = {
  content: [process.env.LABSI_DIR + '/**/*.php', process.env.LABSI_DIR + '/js/*.js'],
  theme: {
    extend: {
      colors: { labsi: { 50:'#f5f3ff',100:'#ede9fe',400:'#a855f7',600:'#7c3aed',700:'#6d28d9',800:'#5b21b6',900:'#4c1d95' } },
      fontFamily: { sans: ['Poppins','Segoe UI','sans-serif'] }
    }
  },
  plugins: []
}
