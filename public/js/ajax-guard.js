(function () {
  const originalFetch = window.fetch;

  window.fetch = async function (...args) {
    const response = await originalFetch.apply(this, args);

    if (response.status === 403) {
      let message = "Vous n'avez pas le droit d'effectuer cette action.";
      try {
        // clone() : le code appelant peut encore lire la réponse normalement
        const data = await response.clone().json();
        if (data && data.message) message = data.message;
      } catch (e) { /* réponse HTML : on garde le message par défaut */ }
      alert(message);
    }

    return response;
  };
})();