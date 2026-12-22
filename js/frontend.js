/**
 * Frontend behaviour of Dotes FAQ Generator (accordion and list modes, search, votes).
 * Loaded once per page; configuration comes from the localized "dotes_faq_frontend" object.
 *
 * Toggles are set up per container; containers whose data-toggle is another mode (added by
 * extensions) are left to them. Search and votes are delegated from the document, so they
 * work once per page whatever the number of FAQs and their display mode.
 *
 * Opening or closing a question dispatches a "dotes-faq:toggle" event on the item
 * (detail: { faqId, open }).
 */
(function () {
    "use strict";

    var cfg = window.dotes_faq_frontend || {};
    cfg.i18n = cfg.i18n || {};

    function escapeText(text) {
        var div = document.createElement("div");
        div.textContent = text == null ? "" : String(text);
        return div.innerHTML;
    }

    // WordPress answers "-1" when the nonce has expired (page kept in a cache for hours).
    function nonceRefused(xhr) {
        return !!xhr && String(xhr.responseText || "").trim() === "-1";
    }

    // Asks the site for a fresh nonce (dotes_faq_nonce action), then calls next(ok).
    function renewNonce(next) {
        jQuery.post(cfg.ajax_url, { action: "dotes_faq_nonce", nonce_action: "dotes_faq_helpful" })
            .done(function (response) {
                var ok = !!(response && response.success && response.data && response.data.nonce);
                if (ok) {
                    cfg.nonce = response.data.nonce;
                }
                next(ok);
            })
            .fail(function () {
                next(false);
            });
    }

    // Sends a request with the page nonce; if it is refused as expired, renews the
    // nonce and sends it again, once. done(response) gets null when it fails.
    function post(data, done, retried) {
        if (!cfg.ajax_url || typeof jQuery === "undefined") {
            return;
        }
        data.nonce = cfg.nonce;
        jQuery.post(cfg.ajax_url, data)
            .done(function (response, status, xhr) {
                if (!retried && nonceRefused(xhr)) {
                    retry();
                    return;
                }
                done(response);
            })
            .fail(function (xhr) {
                if (!retried && nonceRefused(xhr)) {
                    retry();
                    return;
                }
                done(null);
            });

        function retry() {
            renewNonce(function (ok) {
                if (ok) {
                    post(data, done, true);
                } else {
                    done(null);
                }
            });
        }
    }

    function setItemOpen(toggle, open) {
        var item = toggle.closest(".dotes-faq-item");
        var answer = item ? item.querySelector(".dotes-faq-answer") : null;
        var icon = toggle.querySelector(".dotes-faq-icon");

        if (!item || !answer) {
            return;
        }
        item.classList.toggle("active", open);
        answer.style.display = open ? "block" : "none";
        answer.setAttribute("aria-hidden", open ? "false" : "true");
        toggle.setAttribute("aria-expanded", open ? "true" : "false");
        if (icon) {
            var closed = icon.getAttribute("data-icon-closed");
            var opened = icon.getAttribute("data-icon-open");
            if (closed && opened) {
                icon.className = "dotes-faq-icon " + (open ? opened : closed);
            } else {
                icon.classList.toggle("fa-chevron-up", open);
                icon.classList.toggle("fa-chevron-down", !open);
            }
        }
    }

    function initContainer(container) {
        var mode = container.getAttribute("data-toggle") || cfg.default_mode || "accordion";
        var toggles = container.querySelectorAll(".dotes-faq-toggle");

        if (mode !== "accordion" && mode !== "list") {
            return;
        }

        // List mode: answers stay open, questions are not toggles.
        if (mode === "list") {
            container.setAttribute("data-toggle", "list");
            toggles.forEach(function (toggle) {
                setItemOpen(toggle, true);
            });
            return;
        }

        toggles.forEach(function (toggle) {
            toggle.addEventListener("click", function () {
                var item = toggle.closest(".dotes-faq-item");
                var open = !item.classList.contains("active");

                // Accordion: one open question per container.
                if (open) {
                    toggles.forEach(function (other) {
                        if (other !== toggle) {
                            setItemOpen(other, false);
                        }
                    });
                }
                setItemOpen(toggle, open);

                item.dispatchEvent(new CustomEvent("dotes-faq:toggle", {
                    bubbles: true,
                    detail: { faqId: item.getAttribute("data-faq-id"), open: open }
                }));
            });
        });

        // "Abrir primeira FAQ automaticamente".
        if (cfg.auto_open_first && toggles.length) {
            setItemOpen(toggles[0], true);
        }
    }

    // Search: filters the questions of the FAQ the field belongs to.
    function onSearch(input) {
        var container = input.closest(".dotes-faq-container") || document;
        var term = input.value.toLowerCase();
        var visible = 0;

        container.querySelectorAll(".dotes-faq-item").forEach(function (item) {
            var question = item.querySelector(".dotes-faq-question-text");
            var answer = item.querySelector(".dotes-faq-answer-content");
            var text = ((question ? question.textContent : "") + " " + (answer ? answer.textContent : "")).toLowerCase();
            var match = text.indexOf(term) !== -1;

            item.style.display = match ? "" : "none";
            if (match) {
                visible++;
            }
        });

        var list = container.querySelector(".dotes-faq-items");
        var message = container.querySelector(".dotes-faq-no-results");
        if (!visible && term.length && list) {
            if (!message) {
                message = document.createElement("div");
                message.className = "dotes-faq-no-results";
                message.textContent = cfg.i18n.no_results || "";
                list.appendChild(message);
            }
            message.style.display = "block";
        } else if (message) {
            message.style.display = "none";
        }
    }

    function showVoted(box, voteType) {
        box.innerHTML = "<span class=\"dotes-faq-helpful-text\">" + escapeText((cfg.i18n.already_voted || "") + " " + (voteType === "helpful" ? cfg.i18n.helpful : cfg.i18n.not_helpful)) + "</span>";
    }

    function onVote(button) {
        var box = button.closest(".dotes-faq-helpful");
        var faqId = button.getAttribute("data-faq-id");

        if (!box || box.getAttribute("data-busy")) {
            return;
        }
        box.setAttribute("data-busy", "1");
        box.querySelectorAll(".dotes-faq-helpful-btn").forEach(function (btn) {
            btn.classList.remove("selected");
            btn.disabled = true;
        });
        button.classList.add("selected");

        post({ action: "dotes_faq_helpful_vote", faq_id: faqId, vote_type: button.getAttribute("data-action") }, function (response) {
            var message = response && response.success ? cfg.i18n.thanks : (response && typeof response.data === "string" && response.data) || cfg.i18n.vote_error || cfg.i18n.thanks;
            box.innerHTML = "<span class=\"dotes-faq-helpful-text\">" + escapeText(message) + "</span>";
        });
    }

    // One request for every question with vote buttons on the page.
    function loadVotes() {
        var boxes = {};
        document.querySelectorAll(".dotes-faq-helpful-btn[data-faq-id]").forEach(function (button) {
            var box = button.closest(".dotes-faq-helpful");
            var id = button.getAttribute("data-faq-id");
            if (box && id) {
                (boxes[id] = boxes[id] || []).indexOf(box) === -1 && boxes[id].push(box);
            }
        });

        var ids = Object.keys(boxes);
        if (!ids.length) {
            return;
        }
        post({ action: "dotes_faq_check_vote", faq_ids: ids }, function (response) {
            var votes = response && response.success && response.data ? response.data.votes || {} : {};
            Object.keys(votes).forEach(function (id) {
                (boxes[id] || []).forEach(function (box) {
                    showVoted(box, votes[id]);
                });
            });
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll(".dotes-faq-container").forEach(initContainer);

        document.addEventListener("input", function (event) {
            if (event.target.classList && event.target.classList.contains("dotes-faq-search")) {
                onSearch(event.target);
            }
        });

        document.addEventListener("click", function (event) {
            var button = event.target.closest ? event.target.closest(".dotes-faq-helpful-btn") : null;
            if (button) {
                event.preventDefault();
                onVote(button);
            }
        });

        loadVotes();
    });
})();
