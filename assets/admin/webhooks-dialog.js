jQuery(function ($) {
  // Cria um modal único e reutilizável
  const $dialog = $('<div id="httfox-confirm-dialog" />')
    .appendTo("body")
    .hide();

  let pendingForm = null;

  function forceSubmit(form) {
    // Preferível (dispara validação e respeita o fluxo normal)
    if (typeof form.requestSubmit === "function") {
      form.requestSubmit();
      return;
    }

    // Fallback que ignora shadowing do name="submit"
    HTMLFormElement.prototype.submit.call(form);
  }

  function openConfirm({ title, message, variant }) {
    $dialog.html(`<p style="margin:0;">${message}</p>`);

    const confirmClass =
      variant === "danger"
        ? "button button-primary httfox-button-danger"
        : "button button-primary";

    $dialog.dialog({
      title: title || "Confirmar ação",
      modal: true,
      resizable: false,
      draggable: false,
      width: 520,
      dialogClass: "wp-dialog",
      buttons: [
        {
          text: "Cancelar",
          class: "button",
          click: function () {
            pendingForm = null;
            $(this).dialog("close");
          },
        },
        {
          text: variant === "danger" ? "Seguir mesmo assim" : "Confirmar",
          class: confirmClass,
          click: function () {
            const form = pendingForm;
            pendingForm = null;
            $(this).dialog("close");

            if (form) {
              form.dataset.httfoxConfirmed = "1";
              form.submit(); // GPT: Quando clico em remover/atualizar e confirmo para seguir, apenas o dataset acima é gerado. O submit não ocorre...
            }

            if (form) {
              forceSubmit(form);
            }
          },
        },
      ],
      close: function () {
        $dialog.html("");
      },
    });
  }

  // Intercepta submit de qualquer form com confirmação
  $(document).on("submit", "form[data-httfox-confirm]", function (e) {
    const form = this;

    if (form.dataset.httfoxConfirmed === "1") {
      form.dataset.httfoxConfirmed = "0";
      return;
    }

    e.preventDefault();

    pendingForm = form;

    openConfirm({
      title: $(form).attr("data-httfox-confirm-title") || "Confirmar",
      message: $(form).attr("data-httfox-confirm") || "Tem certeza?",
      variant: $(form).attr("data-httfox-confirm-variant") || "primary",
    });
  });
});
