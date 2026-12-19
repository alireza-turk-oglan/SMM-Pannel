/** @format */

(document.addEventListener("submit", (e) => {
  const t = e.target.querySelector('button[type="submit"],button:not([type])');
  t && ((t.disabled = !0), (t.dataset.old = t.textContent), (t.textContent = "در حال ارسال…"));
}),
  (function () {
    const e = (e) => {
        return ((t = e),
        String(t || "")
          .replace(/[۰-۹]/g, (e) => String("۰۱۲۳۴۵۶۷۸۹".indexOf(e)))
          .replace(/[٠-٩]/g, (e) => String("٠١٢٣٤٥٦٧٨٩".indexOf(e)))).replace(/[^0-9]/g, "");
        var t;
      },
      t = (e) => Math.max(0, Number(e) || 0).toLocaleString("en-US");
    document.querySelectorAll("[data-money-input]").forEach((r) => {
      const n = () => {
        const n = e(r.value);
        r.value = n ? t(n) : "";
      };
      (r.addEventListener("input", n), r.addEventListener("blur", n));
    });
    const r = document.getElementById("order-category"),
      n = document.getElementById("order-service"),
      a = document.getElementById("order-quantity");
    if (r && n && a) {
      const o = Array.from(n.options),
        c = n.value,
        s = () => {
          const e = r.value;
          if (
            (o.forEach((t, r) => {
              0 !== r && (t.hidden = "0" !== e && t.dataset.category !== e);
            }),
            n.selectedOptions[0]?.hidden)
          ) {
            const e = o.find((e) => e.value && !e.hidden);
            n.value = e ? e.value : "";
          }
          i();
        },
        i = () => {
          const r = n.selectedOptions[0],
            o = document.getElementById("order-service-name"),
            c = document.getElementById("order-service-description"),
            s = document.getElementById("order-unit-price"),
            i = document.getElementById("order-min"),
            d = document.getElementById("order-max"),
            l = document.getElementById("order-total");
          if (!r || !r.value)
            return (
              (o.textContent = "جزئیات خدمت"),
              (c.textContent = "خدمتی در این دسته‌بندی موجود نیست."),
              (s.textContent = i.textContent = d.textContent = "-"),
              (l.textContent = "۰ تومان"),
              a.removeAttribute("min"),
              void a.removeAttribute("max")
            );
          const u = Number(r.dataset.price || 0),
            m = Number(r.dataset.min || 0),
            v = Number(r.dataset.max || 0),
            g = Number(e(a.value) || 0);
          ((o.textContent = r.dataset.name || r.textContent),
            (c.textContent = r.dataset.description || "توضیحی برای این خدمت ثبت نشده است."),
            (s.textContent = t(u) + " تومان"),
            (i.textContent = t(m)),
            (d.textContent = t(v)),
            (a.min = m),
            (a.max = v),
            g > v && (a.value = v),
            g > 0 && g < m && (a.value = m));
          const y = Number(e(a.value) || 0);
          l.textContent = t(Math.ceil((y * u) / 1e3)) + " تومان";
        };
      if ((r.addEventListener("change", s), n.addEventListener("change", i), a.addEventListener("input", i), c)) {
        const e = o.find((e) => e.value === c);
        e && (r.value = e.dataset.category || "0");
      }
      (s(), i());
    }
  })(),
  document.querySelectorAll("[data-balance-open]").forEach((e) =>
    e.addEventListener("click", () => {
      const t = document.getElementById(e.dataset.balanceOpen);
      if (t) {
        t.showModal();
        const e = t.querySelector("[name=amount]");
        e && ((e.value = ""), e.focus());
      }
    }),
  ),
  document.querySelectorAll(".balance-dialog").forEach((e) => {
    const t = e.querySelector(".balance-dialog-close");
    (t && t.addEventListener("click", () => e.close()),
      e.addEventListener("click", (t) => {
        t.target === e && e.close();
      }));
  }),
  (function () {
    const e = Array.from(document.querySelectorAll(".sidebar-group"));
    if (!e.length) return;
    const t = "smm-sidebar-open-group",
      r = (e) => (e.querySelector("summary")?.textContent || "").trim();
    let n = null;
    try {
      n = sessionStorage.getItem(t);
    } catch (e) {}
    (n &&
      e.forEach((e) => {
        e.open = r(e) === n;
      }),
      e.forEach((n) => {
        (n.addEventListener("toggle", () => {
          (n.open &&
            e.forEach((e) => {
              e !== n && (e.open = !1);
            }),
            (() => {
              const n = e.find((e) => e.open);
              try {
                n ? sessionStorage.setItem(t, r(n)) : sessionStorage.removeItem(t);
              } catch (e) {}
            })());
        }),
          n.querySelectorAll("a").forEach((a) => {
            a.addEventListener("click", () => {
              ((n.open = !0),
                e.forEach((e) => {
                  e !== n && (e.open = !1);
                }));
              try {
                sessionStorage.setItem(t, r(n));
              } catch (e) {}
            });
          }));
      }));
  })(),
  (function () {
    const e = Array.from(document.querySelectorAll(".settings-group"));
    e.forEach((t) =>
      t.addEventListener("toggle", () => {
        t.open &&
          e.forEach((e) => {
            e !== t && (e.open = !1);
          });
      }),
    );
  })(),
  document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".faq-section").forEach(function (e) {
      const t = e.querySelectorAll("details.faq-item");
      t.forEach(function (e) {
        (e.removeAttribute("open"),
          e.addEventListener("toggle", function () {
            e.open &&
              t.forEach(function (t) {
                t !== e && t.open && (t.open = !1);
              });
          }));
      });
    });
  }),
  (function () {
    const e = new Set(["area", "base", "br", "col", "embed", "hr", "img", "input", "link", "meta", "param", "source", "track", "wbr"]),
      t = new Set([
        "address",
        "article",
        "aside",
        "blockquote",
        "body",
        "caption",
        "dd",
        "details",
        "dialog",
        "div",
        "dl",
        "dt",
        "fieldset",
        "figcaption",
        "figure",
        "footer",
        "form",
        "h1",
        "h2",
        "h3",
        "h4",
        "h5",
        "h6",
        "header",
        "hr",
        "html",
        "li",
        "main",
        "nav",
        "ol",
        "p",
        "section",
        "summary",
        "table",
        "tbody",
        "td",
        "tfoot",
        "th",
        "thead",
        "tr",
        "ul",
      ]);
    function r(r) {
      const n =
          String(r || "")
            .replace(/>\s*</g, "><")
            .match(/<!--[\s\S]*?-->|<![^>]*>|<\?[\s\S]*?\?>|<[^>]+>|[^<]+/g) || [],
        a = [];
      let o = 0;
      for (const r of n) {
        const n = r.trim();
        if (n) {
          if (n.startsWith("</")) {
            const e = (n.match(/^<\/\s*([\w:-]+)/) || [])[1]?.toLowerCase();
            (e && t.has(e) && (o = Math.max(0, o - 1)), a.push("  ".repeat(o) + n));
            continue;
          }
          if (n.startsWith("<")) {
            const r = (n.match(/^<\s*([\w:-]+)/) || [])[1]?.toLowerCase();
            (a.push("  ".repeat(o) + n), r && t.has(r) && !e.has(r) && !/\/\s*>$/.test(n) && o++);
            continue;
          }
          a.push("  ".repeat(o) + n);
        }
      }
      return a.join("\n");
    }
    (document.querySelectorAll('.html-source-editor, .faq-editor-form textarea[name="answer"], .faq-admin-item textarea[name="answer"]').forEach((e) => {
      e.value.trim() && (e.value = r(e.value));
    }),
      document.querySelectorAll("[data-format-html]").forEach((e) =>
        e.addEventListener("click", () => {
          const t = e.closest("label")?.querySelector("textarea");
          t && ((t.value = r(t.value)), t.focus());
        }),
      ),
      document.querySelectorAll('.html-source-editor, .faq-editor-form textarea[name="answer"], .faq-admin-item textarea[name="answer"]').forEach((e) =>
        e.addEventListener("keydown", (t) => {
          "Tab" === t.key && (t.preventDefault(), e.setRangeText("  ", e.selectionStart, e.selectionEnd, "end"));
        }),
      ));
  })(),
  (function () {
    const e = (e) =>
        String(e || "")
          .toLocaleLowerCase("fa")
          .replace(/[ي]/g, "ی")
          .replace(/[ك]/g, "ک")
          .trim(),
      t = document.getElementById("services-search");
    if (t) {
      const r = Array.from(document.querySelectorAll(".service-row[data-service-search]"));
      t.addEventListener("input", () => {
        const n = e(t.value);
        let a = 0;
        r.forEach((t) => {
          const r = t.dataset.serviceSearch || t.querySelector(".service-main h3")?.textContent || "",
            o = e(r).includes(n);
          ((t.hidden = !o), o && a++);
        });
        let o = document.getElementById("services-search-empty");
        (o ||
          ((o = document.createElement("p")),
          (o.id = "services-search-empty"),
          (o.className = "service-search-empty"),
          t.closest("label")?.parentNode?.insertBefore(o, document.querySelector(".service-list")?.nextSibling)),
          o && (o.textContent = a ? "" : "خدمتی با این عبارت پیدا نشد."),
          o && (o.hidden = a > 0));
      });
    }
    const r = document.getElementById("order-search"),
      n = document.getElementById("order-category"),
      a = document.getElementById("order-service"),
      o = document.getElementById("order-service-results");
    if (!(r && n && a && o)) return;
    const c = Array.from(a.options).filter((e) => e.value),
      s = () => {
        ((o.hidden = !0), r.setAttribute("aria-expanded", "false"));
      },
      i = () => {
        const t = e(r.value),
          i = (n.value, c.filter((r) => !t || e(r.dataset.name || r.textContent).includes(t)));
        if ((o.replaceChildren(), i.length))
          i.slice(0, 60).forEach((e) => {
            const t = document.createElement("button");
            ((t.type = "button"), (t.className = "service-search-option"), t.setAttribute("role", "option"), t.setAttribute("aria-selected", e.value === a.value ? "true" : "false"));
            const n = document.createElement("strong");
            n.textContent = e.dataset.name || e.textContent;
            const c = document.createElement("small");
            ((c.textContent =
              "حداقل " +
              Number(e.dataset.min || 0).toLocaleString("fa-IR") +
              " · حداکثر " +
              Number(e.dataset.max || 0).toLocaleString("fa-IR") +
              " · " +
              Number(e.dataset.price || 0).toLocaleString("fa-IR") +
              " تومان برای هر ۱۰۰۰"),
              t.append(n, c),
              t.addEventListener("click", () => {
                ((n.value = e.dataset.category || "0"),
                  n.dispatchEvent(new Event("change", { bubbles: !0 })),
                  (a.value = e.value),
                  a.dispatchEvent(new Event("change", { bubbles: !0 })),
                  (r.value = e.dataset.name || e.textContent),
                  s());
              }),
              o.append(t));
          });
        else {
          const e = document.createElement("div");
          ((e.className = "service-search-empty"), (e.textContent = "خدمتی با این عبارت پیدا نشد."), o.append(e));
        }
        ((o.hidden = !1), r.setAttribute("aria-expanded", "true"));
      };
    (r.addEventListener("input", i),
      r.addEventListener("focus", i),
      n.addEventListener("change", () => {
        const e = c.find((e) => e.value === a.value);
        (!e || ("0" !== n.value && e.dataset.category !== n.value) ? (r.value = "") : (r.value = e.dataset.name || e.textContent), i());
      }),
      a.addEventListener("change", () => {
        const e = c.find((e) => e.value === a.value);
        e && (r.value = e.dataset.name || e.textContent);
      }),
      document.addEventListener("click", (e) => {
        e.target.closest(".order-service-picker") || s();
      }),
      r.addEventListener("keydown", (e) => {
        ("Escape" === e.key && s(), "ArrowDown" !== e.key || o.hidden || (e.preventDefault(), o.querySelector("button")?.focus()));
      }),
      o.addEventListener("keydown", (e) => {
        "Escape" === e.key && (s(), r.focus());
      }));
    const d = c.find((e) => e.selected && e.value);
    (d && (r.value = d.dataset.name || d.textContent),
      d || 1 !== c.length || ((a.value = c[0].value), (r.value = c[0].dataset.name || c[0].textContent), a.dispatchEvent(new Event("change", { bubbles: !0 }))));
  })(),
  (function () {
    const e = document.getElementById("trust-badge-editor-list"),
      t = document.getElementById("add-trust-badge");
    if (!e || !t) return;
    const r = (t) => {
      t.querySelector(".remove-trust-badge")?.addEventListener("click", () => {
        e.querySelectorAll(".trust-badge-editor-row").length > 1
          ? t.remove()
          : t.querySelectorAll("input,textarea").forEach((e) => {
              "checkbox" === e.type ? (e.checked = !0) : (e.value = "");
            });
      });
    };
    (e.querySelectorAll(".trust-badge-editor-row").forEach(r),
      t.addEventListener("click", () => {
        const t = e.querySelector(".trust-badge-editor-row")?.cloneNode(!0);
        t &&
          (t.querySelectorAll("input").forEach((t) => {
            "checkbox" === t.type ? ((t.checked = !0), (t.name = "badge_active[" + e.querySelectorAll(".trust-badge-editor-row").length + "]")) : (t.value = "");
          }),
          t.querySelectorAll("textarea").forEach((e) => (e.value = "")),
          e.append(t),
          r(t));
      }),
      e.closest("form")?.addEventListener("submit", () => {
        e.querySelectorAll(".trust-badge-editor-row").forEach((e, t) => {
          const r = e.querySelector('input[type="checkbox"][name^="badge_active"]');
          r && (r.name = "badge_active[" + t + "]");
        });
      }));
  })(),
  (function () {
    const e = document.querySelector(".mobile-menu-toggle"),
      t = document.getElementById("mobile-sidebar"),
      r = document.querySelector(".sidebar-backdrop");
    if (!e || !t || !r) return;
    const n = () => window.matchMedia("(max-width: 850px)").matches,
      a = (r) => {
        const a = Boolean(r) && n();
        if ((document.body.classList.toggle("mobile-sidebar-open", a), e.setAttribute("aria-expanded", a ? "true" : "false"), e.setAttribute("aria-label", a ? "بستن منو" : "باز کردن منو"), a)) {
          const e = t.querySelector("summary, a, button");
          e && e.focus({ preventScroll: !0 });
        }
      };
    (e.addEventListener("click", () => a(!document.body.classList.contains("mobile-sidebar-open"))),
      r.addEventListener("click", () => a(!1)),
      t.addEventListener("click", (e) => {
        e.target.closest("a") && a(!1);
      }),
      document.addEventListener("keydown", (t) => {
        "Escape" === t.key && document.body.classList.contains("mobile-sidebar-open") && (a(!1), e.focus({ preventScroll: !0 }));
      }),
      window.addEventListener(
        "resize",
        () => {
          n() || a(!1);
        },
        { passive: !0 },
      ));
  })(),
  (function () {
    const e = document.getElementById("user-search"),
      t = document.querySelector(".user-balance-grid");
    if (!e || !t) return;
    const r = Array.from(t.querySelectorAll(".user-balance-card")),
      n = document.getElementById("user-search-empty"),
      a = (e) =>
        String(e || "")
          .replace(/[۰-۹]/g, (e) => String("۰۱۲۳۴۵۶۷۸۹".indexOf(e)))
          .replace(/[٠-٩]/g, (e) => String("٠١٢٣٤٥٦٧٨٩".indexOf(e)))
          .toLocaleLowerCase("fa")
          .replace(/[\s\u200c\u200f]+/g, "")
          .trim(),
      o = () => {
        const t = a(e.value);
        let o = 0;
        (r.forEach((e) => {
          const r = a(e.dataset.userSearch || e.textContent),
            n = !t || r.includes(t);
          ((e.hidden = !n), n && o++);
        }),
          n && (n.hidden = 0 !== o));
      };
    (e.addEventListener("input", o), e.addEventListener("search", o), o());
  })(),
  (function () {
    const e = Array.from(document.querySelectorAll(".header-nav-dropdown"));
    (e.forEach((t) => {
      (t.removeAttribute("open"),
        t.addEventListener("toggle", () => {
          t.open &&
            e.forEach((e) => {
              e !== t && (e.open = !1);
            });
        }),
        t.querySelectorAll("a").forEach((e) =>
          e.addEventListener("click", () => {
            t.open = !1;
          }),
        ));
    }),
      document.addEventListener("click", (t) => {
        t.target.closest(".header-nav-dropdown") || e.forEach((e) => (e.open = !1));
      }),
      document.addEventListener("keydown", (t) => {
        "Escape" === t.key && e.forEach((e) => (e.open = !1));
      }));
  })(),
  (function () {
    const e = document.querySelector(".admin-services-panel");
    if (!e) return;
    const t = window.location.href,
      r = document.getElementById("service-edit-dialog"),
      n = r?.querySelector("form"),
      a = document.getElementById("admin-services-list"),
      o = document.getElementById("services-bulk-delete"),
      c = document.getElementById("services-select-all"),
      s = document.getElementById("services-selected-count"),
      i = document.getElementById("service-toast-region"),
      d = (e) => String(e ?? "").replace(/[&<>"']/g, (e) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[e]),
      l = (e) => Number(e || 0).toLocaleString("en-US") + " تومان",
      u = (e, t = "success") => {
        if (!i) return;
        const r = document.createElement("div");
        ((r.className = "service-toast " + ("error" === t ? "is-error" : "is-success")),
          (r.textContent = e),
          i.append(r),
          requestAnimationFrame(() => r.classList.add("is-visible")),
          setTimeout(() => {
            (r.classList.remove("is-visible"), setTimeout(() => r.remove(), 220));
          }, 3400));
      },
      m = () => Array.from(a?.querySelectorAll(".service-row-check:checked") || []).map((e) => e.value),
      v = () => {
        const e = m(),
          t = Array.from(a?.querySelectorAll(".service-row-check") || []);
        (t.forEach((e) => e.closest("tr")?.classList.toggle("is-selected", e.checked)),
          o && (o.disabled = !e.length),
          s && (s.textContent = e.length.toLocaleString("fa-IR") + " خدمت انتخاب شده"),
          c && ((c.checked = t.length > 0 && e.length === t.length), (c.indeterminate = e.length > 0 && e.length < t.length)));
      },
      g = async (e) => {
        const r = await fetch(t, { method: "POST", headers: { "X-Requested-With": "XMLHttpRequest", Accept: "application/json" }, body: e, credentials: "same-origin" });
        let n;
        try {
          n = await r.json();
        } catch (e) {
          throw new Error("پاسخ سرور قابل خواندن نیست.");
        }
        if (!r.ok || !n.success) throw new Error(n.message || "عملیات انجام نشد.");
        return n;
      },
      y = n?.elements.namedItem("price"),
      h = (e) =>
        String(e ?? "")
          .replace(/[٬,\s]/g, "")
          .replace(/[^0-9.]/g, ""),
      p = (e) => {
        const t = h(e);
        if (!t) return "";
        const r = t.split(".");
        return Number(r.shift() || 0).toLocaleString("en-US") + (r.length ? "." + r.join("") : "");
      };
    y?.addEventListener("input", () => {
      const e = y.selectionStart ?? y.value.length,
        t = y.value.slice(0, e),
        r = h(t).length;
      y.value = p(y.value);
      let n = 0,
        a = 0;
      for (; n < y.value.length && a < r; ) (/[0-9.]/.test(y.value[n]) && a++, n++);
      y.setSelectionRange(n, n);
    });
    const f = () => r?.close();
    (e.addEventListener("click", async (t) => {
      const o = t.target.closest(".service-edit-btn"),
        c = t.target.closest(".service-delete-btn");
      if (o)
        ((e) => {
          try {
            const t = JSON.parse(e.dataset.service || "{}");
            (Object.entries(t).forEach(([e, t]) => {
              const r = n.elements.namedItem(e);
              r && (r.value = t ?? "");
            }),
              y && (y.value = p(t.price)),
              r.showModal(),
              n.elements.namedItem("name")?.focus());
          } catch (e) {
            u("اطلاعات خدمت قابل بارگذاری نیست.", "error");
          }
        })(o.closest("tr"));
      else if (c) {
        const t = c.closest("tr");
        if (!confirm("این خدمت حذف شود؟")) return;
        c.disabled = !0;
        try {
          const r = new FormData();
          (r.set("_csrf", e.querySelector('[name="_csrf"]').value), r.set("action", "delete"), r.set("id", t.dataset.serviceRow));
          const n = await g(r);
          (t.remove(),
            v(),
            a.querySelector("tr") || a.closest(".tablewrap").insertAdjacentHTML("beforebegin", '<p class="muted" id="services-empty-state">موردی برای نمایش وجود ندارد.</p>'),
            u(n.message));
        } catch (e) {
          (u(e.message, "error"), (c.disabled = !1));
        }
      }
    }),
      c?.addEventListener("change", () => {
        (a.querySelectorAll(".service-row-check").forEach((e) => (e.checked = c.checked)), v());
      }),
      a?.addEventListener("change", (e) => {
        e.target.matches(".service-row-check") && v();
      }),
      o?.addEventListener("click", async () => {
        const t = m();
        if (t.length && confirm("تعداد " + t.length + " خدمت حذف شود؟")) {
          o.disabled = !0;
          try {
            const r = new FormData();
            (r.set("_csrf", e.querySelector('[name="_csrf"]').value), r.set("action", "bulk_delete"), t.forEach((e) => r.append("ids[]", e)));
            const n = await g(r);
            (t.forEach((e) => a.querySelector('[data-service-row="' + e + '"]')?.remove()),
              v(),
              a.querySelector("tr") || a.closest(".tablewrap").insertAdjacentHTML("beforebegin", '<p class="muted" id="services-empty-state">موردی برای نمایش وجود ندارد.</p>'),
              u(n.message));
          } catch (e) {
            (u(e.message, "error"), v());
          }
        }
      }),
      e.querySelector(".admin-service-create-form")?.addEventListener("submit", async (e) => {
        e.preventDefault();
        const t = e.currentTarget,
          r = t.querySelector('button[type="submit"]');
        r.disabled = !0;
        try {
          const e = await g(new FormData(t));
          (document.getElementById("services-empty-state")?.remove(),
            a
              ? a.insertAdjacentHTML(
                  "afterbegin",
                  ((n = e.service),
                  '<tr data-service-row="' +
                    Number(n.id) +
                    '" data-service="' +
                    d(
                      JSON.stringify({
                        id: Number(n.id),
                        category_id: Number(n.category_id),
                        name: n.name,
                        description: n.description,
                        price: Number(n.price),
                        min: Number(n.min),
                        max: Number(n.max),
                      }),
                    ) +
                    '"><td data-label="انتخاب"><input type="checkbox" class="service-row-check" value="' +
                    Number(n.id) +
                    '" aria-label="انتخاب خدمت"></td><td data-label="شناسه">' +
                    Number(n.id) +
                    '</td><td data-label="خدمت" class="service-row-name">' +
                    d(n.name) +
                    '</td><td data-label="دسته" class="service-row-category">' +
                    d(n.category || "") +
                    '</td><td data-label="قیمت" class="service-row-price">' +
                    l(n.price) +
                    '</td><td data-label="Min/Max" class="service-row-limits">' +
                    t(n.min) +
                    " / " +
                    t(n.max) +
                    '</td><td data-label="وضعیت">' +
                    (1 === Number(n.active) ? "فعال" : "غیرفعال") +
                    '</td><td data-label="عملیات" class="service-row-actions"><a class="service-preview-icon" href="?p=service&id=' +
                    Number(n.id) +
                    '" target="_blank" rel="noopener" title="مشاهده صفحه خدمت" aria-label="مشاهده صفحه خدمت"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></a> <button type="button" class="button danger service-delete-btn">حذف</button> <button type="button" class="button secondary service-edit-btn">ویرایش</button></td></tr>'),
                )
              : u("خدمت اضافه شد؛ برای نمایش فهرست صفحه را دوباره باز کنید."),
            t.reset(),
            v(),
            u(e.message));
        } catch (e) {
          u(e.message, "error");
        } finally {
          r.disabled = !1;
        }
        var n;
      }),
      n?.addEventListener("submit", async (e) => {
        e.preventDefault();
        const t = n.querySelector('button[type="submit"]');
        if (t) {
          t.disabled = !0;
          try {
            const e = new FormData(n);
            e.set("price", h(y?.value));
            const t = await g(e),
              r = t.service,
              o = a.querySelector('[data-service-row="' + r.id + '"]');
            (o &&
              ((o.dataset.service = JSON.stringify({
                id: Number(r.id),
                category_id: Number(r.category_id),
                name: r.name,
                description: r.description,
                price: Number(r.price),
                min: Number(r.min),
                max: Number(r.max),
              })),
              (o.querySelector(".service-row-name").textContent = r.name),
              (o.querySelector(".service-row-category").textContent = r.category || ""),
              (o.querySelector(".service-row-price").textContent = l(r.price)),
              (o.querySelector(".service-row-limits").textContent = Number(r.min).toLocaleString("en-US") + " / " + Number(r.max).toLocaleString("en-US"))),
              f(),
              u(t.message));
          } catch (e) {
            u(e.message, "error");
          } finally {
            t.disabled = !1;
          }
        }
      }),
      r?.querySelectorAll(".service-dialog-close,.service-dialog-cancel").forEach((e) => e.addEventListener("click", f)),
      r?.addEventListener("click", (e) => {
        e.target === r && f();
      }),
      v());
  })(),
  document.querySelectorAll("[data-temporary-notice]").forEach((e) => {
    let t;
    const r = () => {
      e.classList.contains("is-dismissing") || (e.classList.add("is-dismissing"), window.setTimeout(() => e.remove(), 280));
    };
    (e.querySelector(".notice-dismiss")?.addEventListener("click", () => {
      (window.clearTimeout(t), r());
    }),
      (t = window.setTimeout(r, 7e3)));
  }),
  document.querySelectorAll("[data-otp-expiry]").forEach((e) => {
    const t = Number(e.dataset.otpExpiry) || 0,
      r = e.querySelector("[data-otp-validity]"),
      n = document.querySelector("[data-otp-resend]"),
      a = Number(n?.dataset.resendAt) || 0,
      o = () => {
        const e = Math.max(0, t - Math.floor(Date.now() / 1e3)),
          o = Math.max(0, a - Math.floor(Date.now() / 1e3));
        (r && (r.textContent = e ? String(Math.floor(e / 60)).padStart(2, "0") + ":" + String(e % 60).padStart(2, "0") : "منقضی شده"),
          n && ((n.disabled = o > 0), (n.textContent = o ? "ارسال مجدد کد (" + o + " ثانیه)" : "ارسال مجدد کد")));
      };
    (o(), window.setInterval(o, 1e3));
  }));
