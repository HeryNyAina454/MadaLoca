# Test navigateur (facultatif) de la perte de connexion : Chrome piloté par Playwright.
# Installation : pip install playwright && python -m playwright install chromium
# Usage (base neuve, serveur lancé sur le port 8000) : python tests/navigateur_hors_ligne.py
# Il coupe le réseau du navigateur (comme l'onglet Réseau > « Hors ligne » des outils de développement),
# envoie un formulaire, rétablit le réseau, clique sur « Réessayer » et compte les clients dans la base.
import os, re, sqlite3, sys
from playwright.sync_api import sync_playwright
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DB = os.path.join(ROOT, "database", "madaloca.sqlite")
BASE = os.environ.get("APP_URL", "http://localhost:8000")
CHROME = os.environ.get("CHROME")  # chemin d'un Chrome installé (facultatif)
def count(): return sqlite3.connect(DB).execute("select count(*) from customers").fetchone()[0]
ok = []
def check(name, cond): ok.append(cond); print(("  [OK ] " if cond else "  [ÉCHEC] ") + name)
with sync_playwright() as p:
    b = p.chromium.launch(executable_path=CHROME) if CHROME else p.chromium.launch()
    ctx = b.new_context(viewport={"width": 1280, "height": 900})
    pg = ctx.new_page()
    pg.on("pageerror", lambda e: print("  JS error:", e))
    pg.goto(BASE + "/connexion")
    pg.fill("#email", "gerant@madaloca.test"); pg.fill("#password", "gerant123"); pg.click("button[type=submit]")
    pg.wait_for_url("**/clients")
    check("Connexion via fetch puis affichage de la page suivante (adresse mise à jour)", pg.url.endswith("/clients") and pg.is_visible("text=Succès : vous êtes connecté"))
    def fill(lic):
        pg.goto(BASE + "/clients/nouveau")
        pg.fill("#first_name", "Hoby"); pg.fill("#last_name", "Rakotobe"); pg.fill("#phone", "034 99 999 99"); pg.fill("#license_number", lic)
    n0 = count()
    # 1. Coupure du réseau avant l'envoi
    fill("MG-NET-0001")
    ctx.set_offline(True)
    pg.wait_for_timeout(200)
    check("Bandeau « hors ligne » affiché", pg.is_visible("#net-status"))
    pg.click("form[action='/clients'] button[type=submit]")
    pg.wait_for_selector(".net-notice")
    check("Message clair après l'échec", "hors ligne" in pg.inner_text(".net-notice") or "connexion" in pg.inner_text(".net-notice"))
    check("Saisie conservée après l'échec", pg.input_value("#last_name") == "Rakotobe" and pg.input_value("#license_number") == "MG-NET-0001")
    check("Rien n'a été créé", count() == n0)
    if os.environ.get("CAPTURE"): pg.screenshot(path=os.environ["CAPTURE"], full_page=True)
    ctx.set_offline(False)
    pg.wait_for_function("navigator.onLine")
    pg.wait_for_timeout(300)
    check("Bandeau masqué au retour du réseau", not pg.is_visible("#net-status"))
    pg.click(".net-notice button")
    pg.wait_for_url(re.compile(r".*/clients/\d+$"))
    check("Réessayer : client créé, fiche affichée avec le message de succès", count() == n0 + 1 and pg.is_visible("text=Succès : le client a été créé"))
    # 2. La requête arrive au serveur mais la réponse se perd
    fill("MG-NET-0002")
    def lose(route):
        if route.request.method == "POST":
            route.fetch()          # le serveur traite la requête…
            route.abort()          # … mais le navigateur ne reçoit pas la réponse
        else:
            route.continue_()
    pg.route("**/clients", lose)
    pg.click("form[action='/clients'] button[type=submit]")
    pg.wait_for_selector(".net-notice")
    check("Réponse perdue : message d'échec affiché (alors que le client a été créé)", count() == n0 + 2)
    pg.unroute("**/clients")
    pg.click(".net-notice button")
    pg.wait_for_url(re.compile(r".*/clients/\d+$"))
    check("Réessayer après une réponse perdue : aucun doublon, renvoi vers le client déjà créé", count() == n0 + 2 and pg.is_visible("text=Aucun doublon"))
    # 3. Rechargement de la page après l'échec : saisie récupérée
    fill("MG-NET-0003")
    ctx.set_offline(True)
    pg.click("form[action='/clients'] button[type=submit]")
    pg.wait_for_selector(".net-notice")
    ctx.set_offline(False)
    pg.reload()
    check("Après rechargement : saisie récupérée (sessionStorage)", pg.input_value("#license_number") == "MG-NET-0003" and pg.is_visible("text=Saisie précédente récupérée"))
    pg.click("form[action='/clients'] button[type=submit]")
    pg.wait_for_url(re.compile(r".*/clients/\d+$"))
    check("Envoi après récupération : un seul client créé", count() == n0 + 3)
    # 4. Erreur de saisie (422) : la page renvoyée par le serveur s'affiche normalement
    pg.goto(BASE + "/clients/nouveau")
    pg.evaluate("document.querySelector('form[action=\"/clients\"]').noValidate = true; document.querySelector('form[action=\"/clients\"]').removeAttribute('novalidate')")
    pg.evaluate("document.querySelectorAll('[required]').forEach(e => e.removeAttribute('required'))")
    pg.click("form[action='/clients'] button[type=submit]")
    pg.wait_for_selector("text=Le formulaire contient")
    check("Erreurs de validation du serveur affichées (page renvoyée par fetch)", pg.is_visible("text=Le formulaire contient"))
    # 5. Langue (bouton avec name/value) et déconnexion passent aussi par fetch
    pg.click("footer button[value=en]")
    pg.wait_for_selector("html[lang=en]")
    check("Bouton de langue (valeur du bouton envoyée)", pg.get_attribute("html", "lang") == "en")
    pg.click("footer button[value=fr]")
    pg.wait_for_selector("html[lang=fr]")
    b.close()
print(f"\n{sum(ok)} test(s) réussi(s) sur {len(ok)}.")
sys.exit(0 if all(ok) else 1)
