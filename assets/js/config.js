/* =========================================================
   SITE SETTINGS — edit contact details here and they update
   on every page (header, footer, contact page, booking forms).
   ========================================================= */
window.SITE = {
  name: "Riara Tea Tours",
  tagline: "Tea farm & factory experiences in Limuru, Kenya",

  phone: "+254 727 493319",
  whatsapp: "254727493319",          // digits only, no + or spaces
  email: "info@riarateatours.co.ke",

  address: "Riara Farm, Limuru Town",
  plusCode: "VMVR+6M Limuru",
  mapUrl: "https://maps.google.com/?q=VMVR%2B6M+Limuru",
  hours: [
    ["Monday – Saturday", "9:00 AM – 5:00 PM"],
    ["Sunday", "Closed"],
  ],

  social: {
    facebook: "https://www.facebook.com/riarateatours/",
    instagram: "https://www.instagram.com/riaratea/",
    youtube: "https://www.youtube.com/watch?v=vhMPCQSljsg",
  },

  // Numbers shown in the stats band on the home page.
  // Edit, add or remove rows as the business grows.
  stats: [
    ["500+", "Happy guests"],
    ["4", "Signature tours"],
    ["10+", "Farm activities"],
    ["45 min", "From Nairobi"],
  ],

  // Online payment (Pesapal: M-Pesa, Airtel Money, cards).
  // Address of the payment server, e.g. "https://pay.riarateatours.co.ke".
  // "" turns online payment off (shop and tours).
  paymentsUrl: "https://pay.riarateatours.co.ke",
  // Tour bookings: deposit paid online, as a % of the total (balance on arrival).
  depositPercent: 50,
  // Used only when one booking mixes KES and US$ prices: the deposit is then
  // charged in US$, converting the KES part at this rate.
  kesPerUsd: 130,

  // Optional banner shown at the very top of every page.
  // Set to "" to hide it.
  announcement: "",
};
