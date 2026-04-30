jQuery(function ($) {
  const cfg = window.EXAME_WEBHOOKS || {};
  const ajaxUrl = cfg.ajaxUrl;
  const noncePrepare = cfg.noncePrepare;
  const nonceCommit = cfg.nonceCommit;
  const i18n = cfg.i18n || {};

  const $dialog = $('<div id="httfox-token-dialog" />').appendTo("body").hide();

  function openTokenDialog({ token, payload }) {
    const html = `
      <p style="margin-top:0;">
        <strong>Esse token será mostrado agora.</strong><br/>
        Se você perder, só regenerando depois.
      </p>
      <p style="margin:0 0 8px 0;">
        <code style="user-select:all; display:block; padding:10px;">${token}</code>
      </p>
      <p class="description" style="margin:0;">URL: <code>${payload.url}</code></p>
    `;

    $dialog.html(html);

    $dialog.dialog({
      title: i18n.title || "Token gerado",
      modal: true,
      resizable: false,
      draggable: false,
      width: 560,
      dialogClass: "wp-dialog",
      buttons: [
        {
          text: i18n.cancel || "Cancelar",
          class: "button",
          click: function () {
            $(this).dialog("close");
          },
        },
        {
          text: i18n.copyAndSave || "Salvar token",
          class: "button button-primary",
          click: function () {
            const $btnPane = $dialog
              .parent()
              .find(".ui-dialog-buttonpane button");
            $btnPane.prop("disabled", true);

            $.ajax({
              url: ajaxUrl,
              method: "POST",
              dataType: "json",
              data: {
                action: "httfox_webhook_commit_endpoint",
                _ajax_nonce: nonceCommit,
                post_type: payload.post_type,
                label: payload.label,
                url: payload.url,
                token: token,
              },
            })
              .done(function (res) {
                if (!res || !res.success) {
                  alert(res?.data?.message || "Erro ao salvar");
                  $btnPane.prop("disabled", false);
                  return;
                }

                $dialog.html(
                  `<p style="margin:0;">${i18n.savedReload || "Salvo! Recarregando…"}<\/p>`,
                );

                setTimeout(function () {
                  window.location.reload();
                }, 500);
              })
              .fail(function (jqXHR) {
                const msg =
                  jqXHR.responseJSON?.data?.message ||
                  jqXHR.responseText ||
                  `HTTP ${jqXHR.status}`;

                alert(msg);
                $btnPane.prop("disabled", false);
              });
          },
        },
      ],
      close: function () {
        $dialog.html("");
      },
    });
  }

  // Intercepta o submit do formulário de adicionar endpoint
  $(document).on("submit", "#httfox-add-endpoint-form", function (e) {
    e.preventDefault();

    const $form = $(this);
    const post_type = (
      $form.find('input[name="post_type"]').val() || ""
    ).toString();
    const label = ($form.find('input[name="label"]').val() || "").toString();
    const url = ($form.find('input[name="url"]').val() || "").toString();

    if (!ajaxUrl) {
      alert("ajaxUrl vazio. Confere wp_localize_script / handle.");
      return;
    }

    $.ajax({
      url: ajaxUrl,
      method: "POST",
      dataType: "json",
      data: {
        action: "httfox_webhook_prepare_endpoint",
        _ajax_nonce: noncePrepare,
        post_type,
        label,
        url,
      },
    })
      .done(function (res) {
        if (!res || !res.success) {
          alert(res?.data?.message || "Erro ao gerar token");
          return;
        }

        openTokenDialog({
          token: res.data.token,
          payload: {
            post_type: res.data.post_type,
            label: res.data.label,
            url: res.data.url,
          },
        });
      })
      .fail(function (jqXHR) {
        const msg =
          jqXHR.responseJSON?.data?.message ||
          jqXHR.responseText ||
          `HTTP ${jqXHR.status}`;

        alert(msg);
      });
  });
});
