## Decisions
Usar showRegister tal como figura en Git. Comparar las rutas con distinción de mayúsculas y revisar el cambio exacto contra 030df1c8. Compilar cliente y SSR en copia aislada.
## Risks
Windows puede resolver rutas con capitalización incorrecta. La comparación ordinal complementa la compilación local.
