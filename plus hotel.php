const $ = (selector) => document.querySelector(selector);
const $$ = (selector) => [...document.querySelectorAll(selector)];
const authModal = $("#authModal"), bookingModal = $("#bookingModal");
let authMode = "signin", selectedRoom = "VIP";
const prices = { VIP: 52999, Normal: 22999 };

$("#year").textContent = new Date().getFullYear();

$("#themeToggle").addEventListener("click", () => {
  document.body.classList.toggle("dark");
  const dark = document.body.classList.contains("dark");
  $("#themeToggle").textContent = dark ? "☀" : "☾";
  localStorage.setItem("plusHotelTheme", dark ? "dark" : "light");
});
if (localStorage.getItem("plusHotelTheme") === "dark") {
  document.body.classList.add("dark"); $("#themeToggle").textContent = "☀";
}
$("#menuToggle").addEventListener("click", () => $("#mainNav").classList.toggle("open"));
$$('#mainNav a').forEach(a => a.addEventListener("click", () => $("#mainNav").classList.remove("open")));

function openDialog(dialog) { dialog.showModal(); }
$$("[data-close]").forEach(btn => btn.addEventListener("click", () => btn.closest("dialog").close()));
$("#authOpen").addEventListener("click", () => { $("#mainNav").classList.remove("open"); openDialog(authModal); });
$$("[data-tab]").forEach(tab => tab.addEventListener("click", () => {
  authMode = tab.dataset.tab;
  $$("[data-tab]").forEach(t => t.classList.toggle("active", t === tab));
  $("#authName").closest("label").style.display = authMode === "signup" ? "grid" : "none";
  $("#authSubmit").textContent = authMode === "signup" ? "Create account ↗" : "Sign in ↗";
  $("#authPass").autocomplete = authMode === "signup" ? "new-password" : "current-password";
  $("#authMessage").textContent = "";
}));
$("#authName").closest("label").style.display = "none";

$("#authForm").addEventListener("submit", e => {
  e.preventDefault();
  const username = $("#authUser").value.trim(), password = $("#authPass").value;
  if (password.length < 8) return $("#authMessage").textContent = "Please use at least 8 characters for your password.";
  const users = JSON.parse(localStorage.getItem("plusHotelUsers") || "{}");
  if (authMode === "signup") {
    if (users[username]) return $("#authMessage").textContent = "This email or username already has an account. Try signing in.";
    users[username] = { name: $("#authName").value.trim(), password };
    localStorage.setItem("plusHotelUsers", JSON.stringify(users));
    localStorage.setItem("plusHotelCurrentUser", username);
    $("#authMessage").textContent = "Account created! You are now signed in.";
    showToast("Welcome to Plus Hotel!");
  } else {
    if (!users[username] || users[username].password !== password) return $("#authMessage").textContent = "Account not found or password does not match. Check your details or sign up.";
    localStorage.setItem("plusHotelCurrentUser", username);
    $("#authMessage").textContent = `Welcome back, ${users[username].name || username}!`;
    showToast("You are signed in.");
  }
  setTimeout(() => authModal.close(), 900);
});

$$(".book-btn").forEach(btn => btn.addEventListener("click", () => startBooking(btn.dataset.room)));
function startBooking(room) {
  selectedRoom = room;
  $("#bookingRoom").textContent = `${room} Room`;
  $("#bookingPrice").textContent = `${prices[room].toLocaleString()} ETB`;
  $("#bookingMessage").textContent = "";
  $("#proofPreview").textContent = "Your receipt preview will appear here.";
  $("#bookingForm").reset();
  const today = new Date().toISOString().split("T")[0];
  const checkin = $('input[name="checkin"]'), checkout = $('input[name="checkout"]');
  checkin.min = today; checkout.min = today;
  checkin.addEventListener("change", () => { checkout.min = checkin.value; if (checkout.value <= checkin.value) checkout.value = ""; });
  openDialog(bookingModal);
}
$("#proof").addEventListener("change", e => {
  const file = e.target.files[0], preview = $("#proofPreview");
  if (!file) { preview.textContent = "Your receipt preview will appear here."; return; }
  if (!file.type.startsWith("image/")) { preview.textContent = "Please choose an image file."; e.target.value = ""; return; }
  if (file.size > 5 * 1024 * 1024) { preview.textContent = "Image is larger than 5 MB. Please choose a smaller screenshot."; e.target.value = ""; return; }
  const img = document.createElement("img"); img.alt = "Payment receipt preview"; img.src = URL.createObjectURL(file);
  preview.replaceChildren(img);
});
$("#bookingForm").addEventListener("submit", e => {
  e.preventDefault();
  const form = e.currentTarget, data = new FormData(form);
  if (data.get("checkout") <= data.get("checkin")) return $("#bookingMessage").textContent = "Check-out date must be after check-in date.";
  const file = $("#proof").files[0];
  if (!file) return $("#bookingMessage").textContent = "Please attach your payment screenshot.";
  // Front-end demo stores booking details but not receipt bytes; real upload needs a backend.
  const booking = {
    id: "PH-" + Date.now().toString().slice(-7), room: selectedRoom, price: prices[selectedRoom],
    guest: data.get("guest"), checkin: data.get("checkin"), checkout: data.get("checkout"),
    phone: data.get("phone"), payment: data.get("payment"), proofFileName: file.name,
    status: "Pending hotel verification", createdAt: new Date().toISOString()
  };
  const bookings = JSON.parse(localStorage.getItem("plusHotelBookings") || "[]");
  bookings.push(booking); localStorage.setItem("plusHotelBookings", JSON.stringify(bookings));
  $("#bookingMessage").textContent = `Request ${booking.id} saved on this device. Please call 0982942756 or email plushotel@gmail.com to send/confirm your receipt and verify the reservation.`;
  showToast("Booking request saved — pending confirmation.");
  form.querySelector("button[type=submit]").textContent = "Request submitted ✓";
});
function showToast(message) {
  const toast = $("#toast"); toast.textContent = message; toast.classList.add("show");
  setTimeout(() => toast.classList.remove("show"), 3000);
}
