/** @type {import('tailwindcss').Config} */

const colors = require("tailwindcss/colors");

module.exports = {
  content: [
    "./application/views/admin/*.php",
    "./application/views/admin/**/*.php",
    "./application/views/authentication/*.php",
    "./application/views/authentication/**/*.php",
    "./application/views/themes/**/*.php",
    "./application/views/themes/**/**/*.php",
    "./application/views/**/*.php",
    "./modules/**/views/*.php",
    "./modules/**/views/**/*.php",
    "./assets/js/main.js",
    "./assets/js/projects.js",
    "./assets/js/tickets.js",
    "./assets/js/app.js",
    "./assets/js/map.js",
    "./install/*.php",
    "./resources/js/**/*.vue"
  ],
  safelist: [
    {
      pattern:
        /^panel|btn-|bg-|text-|label-|badge-|bg-|dropdown|nav-|nav-tabs|pagination|pagination-|tox-|tagit-|fc-|alert-.*/,
    },
  ],
  prefix: "tw-",
  theme: {
    extend: {
      fontSize: {
        sm: "0.8rem",
        base: "0.9rem",
        normal: "0.84375rem",
      },
      animation: {
        "spin-slow": "spin 3s linear infinite",
      },
    },
    colors: {
      transparent: "transparent",
      inherit: colors.inherit,
      current: "currentColor",

      black: colors.black,
      white: colors.white,

      neutral: colors.gray,
      danger: {
        50: "#fff1f1",
        100: "#ffe0e0",
        200: "#ffc7c7",
        300: "#ffa0a0",
        400: "#ff6b6b",
        500: "#E02525",
        600: "#c91f1f",
        700: "#a91b1b",
        800: "#8c1b1b",
        900: "#741d1d",
      },
      warning: {
        50: "#fff9e6",
        100: "#fff0bd",
        200: "#ffe07a",
        300: "#ffd247",
        400: "#FEC61E",
        500: "#e8ae01",
        600: "#bd8500",
        700: "#976304",
        800: "#7c500a",
        900: "#69420d",
      },
      success: colors.green,
      info: colors.sky,
      primary: {
        50: "#fff1f1",
        100: "#ffe0e0",
        200: "#ffc7c7",
        300: "#ffa0a0",
        400: "#ff6b6b",
        500: "#E02525",
        600: "#c91f1f",
        700: "#a91b1b",
        800: "#8c1b1b",
        900: "#741d1d",
      },
    },
  },
  plugins: [],
  corePlugins: {
    preflight: false,
  },
};
