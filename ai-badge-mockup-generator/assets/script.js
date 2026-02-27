(() => {
  const form = document.getElementById("aibmg-form");
  const loader = document.getElementById("aibmg-loader");
  const loaderText = document.getElementById("aibmg-loader-text");
  const results = document.getElementById("aibmg-results");
  const image = document.getElementById("aibmg-image");

  if (!form || !loader || !loaderText || !results || !image) {
    return;
  }

  const loaderSteps = [
    "Stamping metal...",
    "Filling enamel...",
    "Polishing finish...",
    "Attaching clasp...",
  ];

  let loaderInterval = null;

  const startLoader = () => {
    let idx = 0;
    loader.classList.remove("hidden");
    loaderText.textContent = loaderSteps[idx];

    if (loaderInterval) {
      window.clearInterval(loaderInterval);
    }

    loaderInterval = window.setInterval(() => {
      idx = (idx + 1) % loaderSteps.length;
      loaderText.textContent = loaderSteps[idx];
    }, 1000);
  };

  const stopLoader = () => {
    if (loaderInterval) {
      window.clearInterval(loaderInterval);
      loaderInterval = null;
    }
    loader.classList.add("hidden");
  };

  form.addEventListener("submit", async (event) => {
    event.preventDefault();

    results.classList.add("hidden");
    results.classList.remove("fade-in");
    startLoader();

    const formData = new FormData(form);

    try {
      const response = await fetch(aibmgData.restUrl, {
        method: "POST",
        headers: {
          "X-WP-Nonce": aibmgData.nonce,
        },
        body: formData,
      });

      const data = await response.json();

      if (!response.ok || !data.success) {
        throw new Error(data.message || "Failed to generate badge.");
      }

      image.src = data.image;

      stopLoader();

      results.classList.remove("hidden");
      // Force reflow before animation class for reliable transition.
      void results.offsetWidth;
      results.classList.add("fade-in");
    } catch (error) {
      stopLoader();
      window.alert(error.message || "Something went wrong. Please try again.");
    }
  });
})();
