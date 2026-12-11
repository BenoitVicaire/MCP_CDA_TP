## Relever le nom du serveur ##
name : cda-books
url : http://127.0.0.1:8000/mcp

allowed host : 127.0.0.1 et localhost

## Expliquer pourquoi CategoryTool et BookTool ne sont pas encore exposés ? ##
Parce que dans :
`tools:
                    # TP : ajouter explicitement les classes développées.
                    - 'App\Mcp\Tool\StarterTool'`
On a que starterTool

## Quel composant joue le rôle de client dans cette expérience  ##

MCP Inspector

## À quoi sert tools/list ? En quoi diffère-t-il de tools/call ? ##
tools/list : catalagoue des tools disponisbles avec leur spécificités. 

tools/call : methode qui execute un tool avec les parametre renseigné.

## Pourquoi l'API REST et MCP peuvent-ils coexister dans Symfony ? ""
Les deux interfaces coexistent parce que leur endpoint sont exposés sur des chemin different /api et /mcp