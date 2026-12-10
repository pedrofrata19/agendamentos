/*
 * app.js — melhorias de interface do HotelReserva.
 *
 * Este arquivo apenas melhora a experiência no navegador. A validação
 * definitiva continua sendo feita no servidor (PHP), conforme o PRODUCT.md.
 */
(function () {
  'use strict';

  // Guarda as regras de cada formulário configurado, por id do formulário.
  var formularios = {};

  function obterTextoErro(campo) {
    return document.getElementById('err-' + campo.id);
  }

  function obterAjuda(campo) {
    return document.getElementById('help-' + campo.id);
  }

  function mostrarErro(campo, mensagem) {
    var textoErro = obterTextoErro(campo);
    var ajuda = obterAjuda(campo);

    if (textoErro) {
      textoErro.textContent = mensagem;
    }
    if (ajuda) {
      ajuda.classList.remove('hidden');
    }

    campo.classList.add('input-error');
    campo.setAttribute('aria-invalid', 'true');
  }

  function limparErro(campo) {
    var textoErro = obterTextoErro(campo);
    var ajuda = obterAjuda(campo);

    if (textoErro) {
      textoErro.textContent = '';
    }
    if (ajuda) {
      ajuda.classList.add('hidden');
    }

    campo.classList.remove('input-error');
    campo.removeAttribute('aria-invalid');
  }

  function preenchido(campo) {
    return campo.value.trim() !== '';
  }

  function obrigatorio(mensagem) {
    return function (campo) {
      return preenchido(campo) ? '' : mensagem;
    };
  }

  function validarEmail(campo) {
    var valor = campo.value.trim();

    if (valor === '') {
      return 'Informe seu e-mail.';
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valor)) {
      return 'Informe um e-mail válido.';
    }

    return '';
  }

  function validarConfirmacaoSenha(campo, form) {
    if (!preenchido(campo)) {
      return 'Confirme sua senha.';
    }

    var senha = form.elements['senha'];
    if (senha && campo.value !== senha.value) {
      return 'As senhas não coincidem.';
    }

    return '';
  }

  // Data de hoje no formato YYYY-MM-DD, usando o fuso local.
  function hojeISO() {
    var hoje = new Date();
    var mes = String(hoje.getMonth() + 1).padStart(2, '0');
    var dia = String(hoje.getDate()).padStart(2, '0');

    return hoje.getFullYear() + '-' + mes + '-' + dia;
  }

  function validarCheckinBusca(campo) {
    if (!preenchido(campo)) {
      return 'Informe a data de check-in.';
    }
    if (campo.value < hojeISO()) {
      return 'O check-in não pode ser no passado.';
    }

    return '';
  }

  function validarCheckoutBusca(campo, form) {
    if (!preenchido(campo)) {
      return 'Informe a data de check-out.';
    }

    var checkin = form.elements['checkin'];
    if (checkin && checkin.value && campo.value <= checkin.value) {
      return 'O check-out deve ser depois do check-in.';
    }

    return '';
  }

  function validarHospedesBusca(campo) {
    if (!preenchido(campo)) {
      return 'Informe o número de hóspedes.';
    }

    var valor = parseInt(campo.value, 10);
    if (isNaN(valor) || valor < 1) {
      return 'Informe ao menos 1 hóspede.';
    }

    return '';
  }

  // Valida um único campo e atualiza a mensagem de erro logo abaixo dele.
  function validarCampo(campo, form) {
    var config = formularios[form.id];
    if (!config || !config.regras[campo.name]) {
      return true;
    }

    var mensagem = config.regras[campo.name](campo, form);

    if (mensagem) {
      mostrarErro(campo, mensagem);
      return false;
    }

    limparErro(campo);
    return true;
  }

  // Valida todos os campos e leva o foco ao primeiro campo inválido.
  function validarFormulario(form) {
    var config = formularios[form.id];
    if (!config) {
      return true;
    }

    var primeiroInvalido = null;

    Object.keys(config.regras).forEach(function (nomeCampo) {
      var campo = form.elements[nomeCampo];
      if (!campo) {
        return;
      }

      if (!validarCampo(campo, form) && !primeiroInvalido) {
        primeiroInvalido = campo;
      }
    });

    if (primeiroInvalido) {
      primeiroInvalido.focus();
      return false;
    }

    return true;
  }

  function configurarFormulario(form, regras) {
    formularios[form.id] = { regras: regras };

    var campos = Object.keys(regras)
      .map(function (nome) {
        return form.elements[nome];
      })
      .filter(Boolean);

    campos.forEach(function (campo) {
      // Valida quando o usuário sai do campo.
      campo.addEventListener('blur', function () {
        validarCampo(campo, form);
      });

      // Depois que o campo já tem erro, valida a cada digitação para
      // mostrar o mais cedo possível que o problema foi corrigido.
      campo.addEventListener('input', function () {
        if (campo.getAttribute('aria-invalid') === 'true') {
          validarCampo(campo, form);
        }

        // Revalida campos dependentes que já estão com erro
        // (ex.: confirmação de senha quando a senha muda).
        campos.forEach(function (outroCampo) {
          if (outroCampo !== campo && outroCampo.getAttribute('aria-invalid') === 'true') {
            validarCampo(outroCampo, form);
          }
        });
      });
    });

    form.addEventListener('submit', function (evento) {
      if (!validarFormulario(form)) {
        evento.preventDefault();
      }
    });
  }

  // Exposto para scripts específicos da página (ex.: login de demonstração)
  // validarem o formulário antes de executar sua ação.
  window.HotelReserva = {
    validarFormulario: validarFormulario
  };

  function iniciar() {
    var busca = document.getElementById('form-busca');
    if (busca) {
      configurarFormulario(busca, {
        checkin: validarCheckinBusca,
        checkout: validarCheckoutBusca,
        hospedes: validarHospedesBusca
      });
    }

    var login = document.getElementById('form-login');
    if (login) {
      configurarFormulario(login, {
        email: validarEmail,
        senha: obrigatorio('Informe sua senha.')
      });
    }

    var cadastro = document.getElementById('form-cadastro');
    if (cadastro) {
      configurarFormulario(cadastro, {
        nome: obrigatorio('Informe seu nome.'),
        email: validarEmail,
        senha: obrigatorio('Informe sua senha.'),
        confirmar_senha: validarConfirmacaoSenha
      });
    }

    var recuperar = document.getElementById('form-recuperar');
    if (recuperar) {
      configurarFormulario(recuperar, {
        email: validarEmail
      });
    }

    var redefinir = document.getElementById('form-redefinir');
    if (redefinir) {
      configurarFormulario(redefinir, {
        senha: obrigatorio('Informe sua nova senha.'),
        confirmar_senha: validarConfirmacaoSenha
      });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
  } else {
    iniciar();
  }

  // Usabilidade: um clique na caixa "Mostrar senha" alterna o tipo dos
  // campos indicados em data-mostrar-senha (ids separados por vírgula).
  document.addEventListener('change', function (evento) {
    if (!evento.target || !evento.target.closest) {
      return;
    }

    var caixa = evento.target.closest('[data-mostrar-senha]');
    if (!caixa) {
      return;
    }

    var ids = caixa.getAttribute('data-mostrar-senha').split(',');

    ids.forEach(function (id) {
      var campo = document.getElementById(id.trim());
      if (campo) {
        campo.type = caixa.checked ? 'text' : 'password';
      }
    });
  });
})();
