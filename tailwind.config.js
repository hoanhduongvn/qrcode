/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./app/Views/**/*.php",
    "./public/**/*.js",
  ],
  corePlugins: {
    preflight: false, // VÔ HIỆU HÓA RESET CSS CỦA TAILWIND ĐỂ KHÔNG LÀM VỠ GIAO DIỆN CŨ
  },
  theme: {
    extend: {},
  },
  plugins: [],
}