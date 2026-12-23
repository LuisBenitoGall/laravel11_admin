import { jsxs, jsx } from "react/jsx-runtime";
import { G as Guest } from "./GuestLayout-BrGcrN9k.js";
import { usePage, useForm, Head, Link } from "@inertiajs/react";
import { useEffect } from "react";
import { A as AuthLeftColumn } from "./AuthLeftColumn-B2ZEBG4t.js";
import { C as Checkbox } from "./Checkbox-C9HPJULq.js";
import { I as InputError } from "./InputError-DME5vguS.js";
import { I as InputLabel } from "./InputLabel-uXgJWz9w.js";
import { S as SecondaryButton } from "./SecondaryButton-CXDrSeVp.js";
import { T as TextInput } from "./TextInput-CzxrbIpp.js";
import { u as useTranslation } from "./useTranslation-Nsy_Cpi1.js";
import "./Header-CrOe23WK.js";
function Login({
  status,
  canResetPassword,
  recaptchaSiteKey,
  recaptchaEnabled
}) {
  const { APP_NAME, APP_FULL_NAME, alert: flashAlert } = usePage().props;
  const __ = useTranslation();
  const { data, setData, post, processing, errors, reset } = useForm({
    email: "",
    password: "",
    remember: false,
    recaptcha_token: ""
  });
  const submit = (e) => {
    e.preventDefault();
    if (!recaptchaEnabled) {
      post(route("login"), {
        onFinish: () => reset("password")
      });
      return;
    }
    if (!window.grecaptcha || !recaptchaSiteKey) {
      alert("Error de seguridad: reCAPTCHA no está disponible.");
      return;
    }
    window.grecaptcha.ready(() => {
      window.grecaptcha.execute(recaptchaSiteKey, { action: "login" }).then((token) => {
        setData("recaptcha_token", token);
        post(route("login"), {
          onFinish: () => reset("password")
        });
      }).catch(() => {
        alert("No se ha podido verificar reCAPTCHA. Inténtalo de nuevo.");
      });
    });
  };
  useEffect(() => {
    if (status) {
      alert(status);
    }
  }, [status]);
  return /* @__PURE__ */ jsxs(Guest, { children: [
    /* @__PURE__ */ jsx(Head, { title: "Login" }),
    status && /* @__PURE__ */ jsx("div", { className: "mb-4 font-medium text-sm text-success", children: status }),
    flashAlert && /* @__PURE__ */ jsx("div", { className: "mb-4 font-medium text-sm text-danger", children: flashAlert }),
    /* @__PURE__ */ jsx("div", { className: "auth-page-content overflow-hidden pt-lg-5", id: "auth-page", children: /* @__PURE__ */ jsx("div", { className: "container", children: /* @__PURE__ */ jsx("div", { className: "row mt-5 mt-lg-0", children: /* @__PURE__ */ jsx("div", { className: "col-lg-12", children: /* @__PURE__ */ jsx("div", { className: "card overflow-hidden galaxy-border-none card-bg-fill", children: /* @__PURE__ */ jsxs("div", { className: "row justify-content-center g-0", children: [
      /* @__PURE__ */ jsx(AuthLeftColumn, {}),
      /* @__PURE__ */ jsx("div", { className: "col-lg-6", children: /* @__PURE__ */ jsxs("div", { className: "p-lg-5 p-4", children: [
        /* @__PURE__ */ jsx("div", { children: /* @__PURE__ */ jsx("h5", { className: "text-primary text-bold", children: APP_NAME }) }),
        /* @__PURE__ */ jsxs("form", { onSubmit: submit, children: [
          /* @__PURE__ */ jsxs("div", { children: [
            /* @__PURE__ */ jsx(InputLabel, { htmlFor: "email", value: "Email" }),
            /* @__PURE__ */ jsx(
              TextInput,
              {
                id: "email",
                type: "email",
                name: "email",
                value: data.email,
                className: "mt-1 block w-full",
                autoComplete: "username",
                isFocused: true,
                onChange: (e) => setData("email", e.target.value)
              }
            ),
            /* @__PURE__ */ jsx(
              InputError,
              {
                message: errors.email,
                className: "mt-2"
              }
            )
          ] }),
          /* @__PURE__ */ jsxs("div", { className: "mt-4", children: [
            /* @__PURE__ */ jsx(InputLabel, { htmlFor: "password", value: "Password" }),
            /* @__PURE__ */ jsx(
              TextInput,
              {
                id: "password",
                type: "password",
                name: "password",
                value: data.password,
                className: "mt-1 block w-full",
                autoComplete: "current-password",
                onChange: (e) => setData("password", e.target.value)
              }
            ),
            /* @__PURE__ */ jsx(
              InputError,
              {
                message: errors.password,
                className: "mt-2"
              }
            )
          ] }),
          /* @__PURE__ */ jsx("div", { className: "block mt-4", children: /* @__PURE__ */ jsxs("label", { className: "flex items-center", children: [
            /* @__PURE__ */ jsx(
              Checkbox,
              {
                name: "remember",
                checked: data.remember,
                onChange: (e) => setData("remember", e.target.checked)
              }
            ),
            /* @__PURE__ */ jsx("span", { className: "ms-2 text-sm text-gray-600", children: __("recordarme") })
          ] }) }),
          /* @__PURE__ */ jsx(
            "input",
            {
              type: "hidden",
              name: "recaptcha_token",
              value: data.recaptcha_token || ""
            }
          ),
          /* @__PURE__ */ jsxs("div", { className: "flex items-center justify-end mt-4", children: [
            canResetPassword && /* @__PURE__ */ jsx(
              Link,
              {
                href: route("password.request"),
                className: "underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500",
                children: __("contrasena_olvidada")
              }
            ),
            /* @__PURE__ */ jsx(
              SecondaryButton,
              {
                type: "submit",
                className: "ms-4",
                disabled: processing,
                children: __("login")
              }
            )
          ] })
        ] })
      ] }) })
    ] }) }) }) }) }) })
  ] });
}
export {
  Login as default
};
