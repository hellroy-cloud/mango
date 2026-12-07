/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ["./index.html", "./admin.html", "./login.html", "./js/*.js"],
  safelist: [
    "bg-gold-400/20",
    "text-gold-100",
    "text-gold-300",
    "text-amber-200",
    "text-emerald-300",
    "text-red-300",
    "border-red-400/60",
    "border-t",
    "border-gold-400/10",
  ],
  theme: {
    extend: {
      colors: {
        ink: {
          950: "#0b0806",
          900: "#120e0a",
          800: "#1a1410",
          700: "#241c16",
        },
        gold: {
          100: "#f6ead4",
          200: "#ead7b3",
          300: "#d4b483",
          400: "#c9a36a",
          500: "#b8945a",
          600: "#9a7540",
        },
      },
      fontFamily: {
        display: ['"Cinzel"', "serif"],
        serif: ['"Cormorant Garamond"', "serif"],
        sans: ['"Manrope"', "system-ui", "sans-serif"],
      },
      boxShadow: {
        gold: "0 0 40px rgba(201, 163, 106, 0.18)",
      },
    },
  },
};
