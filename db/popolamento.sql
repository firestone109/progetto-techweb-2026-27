-- Dati di prova di Home Pals. Importare dopo struttura.sql.
-- Le date sono relative al giorno dell'import (CURDATE()), così la demo
-- mostra sempre inserzioni disponibili, assegnate e concluse. Le inserzioni future
-- partono da 205 giorni dopo l'import (circa 7 mesi): restano valide anche se il
-- sito viene corretto molto dopo la consegna.
--
-- Credenziali (solo hash nel database, generati con password_hash):
--   admin / admin        amministratore
--   user  / user         utente semplice
--   marco, sara, ahmed, chiara, tommaso, mei, francoise / homepals1

SET NAMES utf8mb4;

INSERT INTO utente (id, username, email, password_hash, nome, citta, bio, foto, ruolo, creato_il) VALUES
(1, 'admin', 'admin@homepals.example', '$2y$10$EUd4anUXhEV/UvLULHVNlu.bJipPQn4qepoh7RrBcTM2mVh1LOr1G', 'Staff Home Pals', 'Padova', 'Account di amministrazione del sito.', NULL, 'admin', NOW() - INTERVAL 400 DAY),
(2, 'user', 'giulia@homepals.example', '$2y$10$BtylyHxGlyi4y5L9MbmJnOA5UNKOZy2RPFDw63hzsGRxR5hi.f57y', 'Giulia', 'Padova', 'Studio a Padova e adoro i gatti. Quando parto cerco qualcuno che coccoli Luna; quando sono libera faccio volentieri la pet sitter.', 'profilo-giulia.jpg', 'utente', NOW() - INTERVAL 300 DAY),
(3, 'marco', 'marco@homepals.example', '$2y$10$26IRPp0iYoq4B19K0RYx4OLrB/B4IBx.o2GX2gm7.hvGIWYomGe2m', 'Marco', 'Torino', 'Viaggio spesso per lavoro. Rocky e Mimì vanno d''accordo con tutti.', NULL, 'utente', NOW() - INTERVAL 250 DAY),
(4, 'sara', 'sara@homepals.example', '$2y$10$26IRPp0iYoq4B19K0RYx4OLrB/B4IBx.o2GX2gm7.hvGIWYomGe2m', 'Sara', 'Bologna', 'Insegnante, amante dei libri e dei gatti tranquilli.', NULL, 'utente', NOW() - INTERVAL 200 DAY),
(5, 'ahmed', 'ahmed@homepals.example', '$2y$10$26IRPp0iYoq4B19K0RYx4OLrB/B4IBx.o2GX2gm7.hvGIWYomGe2m', 'Ahmed', 'Milano', 'Infermiere in pensione, ho sempre avuto animali in casa.', NULL, 'utente', NOW() - INTERVAL 180 DAY),
(6, 'chiara', 'chiara@homepals.example', '$2y$10$26IRPp0iYoq4B19K0RYx4OLrB/B4IBx.o2GX2gm7.hvGIWYomGe2m', 'Chiara', 'Lecce', 'Vivo in campagna con cani e galline. Mi piace conoscere case nuove.', NULL, 'utente', NOW() - INTERVAL 150 DAY),
(7, 'tommaso', 'tommaso@homepals.example', '$2y$10$26IRPp0iYoq4B19K0RYx4OLrB/B4IBx.o2GX2gm7.hvGIWYomGe2m', 'Tommaso', 'Verona', 'Ho una baita in Lessinia e due cavalli molto pazienti.', NULL, 'utente', NOW() - INTERVAL 120 DAY),
(8, 'mei', 'mei@homepals.example', '$2y$10$26IRPp0iYoq4B19K0RYx4OLrB/B4IBx.o2GX2gm7.hvGIWYomGe2m', 'Mei', 'Firenze', 'Architetta, appassionata di acquari.', NULL, 'utente', NOW() - INTERVAL 90 DAY),
(9, 'francoise', 'francoise@homepals.example', '$2y$10$26IRPp0iYoq4B19K0RYx4OLrB/B4IBx.o2GX2gm7.hvGIWYomGe2m', 'Françoise', 'Bellagio', 'Vivo sul lago con due cani anziani e molto dolci.', NULL, 'utente', NOW() - INTERVAL 60 DAY);

INSERT INTO tipo_alloggio (id, nome) VALUES
(1, 'Appartamento'), (2, 'Monolocale'), (3, 'Casa indipendente'),
(4, 'Villa'), (5, 'Baita'), (6, 'Casale');

INSERT INTO specie (id, nome) VALUES
(1, 'Cane'), (2, 'Gatto'), (3, 'Coniglio'), (4, 'Uccello'),
(5, 'Pesce'), (6, 'Rettile'), (7, 'Cavallo'), (8, 'Animale da cortile');

INSERT INTO servizio (id, nome) VALUES
(1, 'Giardino'), (2, 'Connessione internet'), (3, 'Posto auto'),
(4, 'Auto necessaria'), (5, 'Lavatrice'), (6, 'Aria condizionata'),
(7, 'Vicino ai mezzi pubblici'), (8, 'Adatto a chi lavora da remoto');

INSERT INTO annuncio (id, host_id, tipo_alloggio_id, titolo, citta, descrizione, data_inizio, data_fine, creato_il) VALUES
(1, 2, 1, 'Bilocale luminoso con gatta in centro', 'Padova', 'Bilocale al terzo piano con ascensore, a dieci minuti a piedi dal Prato della Valle. Luna è una gatta tranquilla: mangia due volte al giorno e ama dormire sul davanzale.', CURDATE() + INTERVAL 220 DAY, CURDATE() + INTERVAL 227 DAY, NOW() - INTERVAL 5 DAY),
(2, 3, 1, 'Appartamento con terrazzo alla Crocetta', 'Torino', 'Appartamento silenzioso con terrazzo abitabile. Rocky ha bisogno di due passeggiate al giorno, Mimì è indipendente ma cerca compagnia la sera.', CURDATE() + INTERVAL 210 DAY, CURDATE() + INTERVAL 217 DAY, NOW() - INTERVAL 8 DAY),
(3, 9, 4, 'Villa con giardino sul lago', 'Bellagio', 'Villa con giardino recintato e vista sul lago. Bruno e Olga sono due cani anziani: passeggiate brevi e tanta calma. Serve l''auto per fare la spesa.', CURDATE() + INTERVAL 221 DAY, CURDATE() + INTERVAL 235 DAY, NOW() - INTERVAL 3 DAY),
(4, 4, 1, 'Bilocale nel centro storico', 'Bologna', 'Bilocale a due passi da Santo Stefano, comodo per chi lavora da remoto. Pepe è un gatto curioso che ama giocare con le palline di carta.', CURDATE() + INTERVAL 227 DAY, CURDATE() + INTERVAL 231 DAY, NOW() - INTERVAL 2 DAY),
(5, 6, 6, 'Masseria con cortile in campagna', 'Lecce', 'Masseria ristrutturata con un grande cortile. Ada e Zeus fanno la guardia, le galline vanno chiuse nel pollaio la sera. Le uova sono tue!', CURDATE() + INTERVAL 238 DAY, CURDATE() + INTERVAL 252 DAY, NOW() - INTERVAL 10 DAY),
(6, 5, 3, 'Casa con giardino e un coniglio', 'Milano', 'Casa su due piani con giardino, vicino alla metropolitana. Nuvola vive in giardino in un recinto coperto e mangia fieno e verdura fresca.', CURDATE() + INTERVAL 245 DAY, CURDATE() + INTERVAL 252 DAY, NOW() - INTERVAL 1 DAY),
(7, 7, 5, 'Baita in Lessinia con due cavalli', 'Bosco Chiesanuova', 'Baita in legno a 1100 metri, perfetta per chi ama la montagna. Stella e Fulmine vanno nutriti al mattino e alla sera; serve un minimo di esperienza con i cavalli.', CURDATE() + INTERVAL 260 DAY, CURDATE() + INTERVAL 274 DAY, NOW() - INTERVAL 12 DAY),
(8, 8, 2, 'Monolocale con acquario tropicale', 'Firenze', 'Monolocale in Oltrarno con un acquario di pesci tropicali. Basta controllare la temperatura dell''acqua e dare il mangime una volta al giorno.', CURDATE() + INTERVAL 205 DAY, CURDATE() + INTERVAL 212 DAY, NOW() - INTERVAL 20 DAY),
(9, 4, 1, 'Appartamento vicino ai Giardini Margherita', 'Bologna', 'Appartamento al primo piano con balcone. Pepe resta a casa con te, la pianta grande in salotto va annaffiata ogni tre giorni.', CURDATE() + INTERVAL 214 DAY, CURDATE() + INTERVAL 221 DAY, NOW() - INTERVAL 15 DAY),
(10, 2, 1, 'Bilocale con gatta per una settimana', 'Padova', 'Bilocale in centro con Luna, gatta di casa molto tranquilla.', CURDATE() - INTERVAL 40 DAY, CURDATE() - INTERVAL 33 DAY, NOW() - INTERVAL 70 DAY),
(11, 3, 1, 'Appartamento a Torino con cane e gatto', 'Torino', 'Appartamento con terrazzo, Rocky e Mimì da accudire per una settimana.', CURDATE() - INTERVAL 25 DAY, CURDATE() - INTERVAL 18 DAY, NOW() - INTERVAL 60 DAY),
(12, 8, 2, 'Monolocale in Oltrarno con acquario', 'Firenze', 'Monolocale con acquario da controllare ogni giorno.', CURDATE() - INTERVAL 15 DAY, CURDATE() - INTERVAL 8 DAY, NOW() - INTERVAL 45 DAY);

INSERT INTO annuncio_servizio (annuncio_id, servizio_id) VALUES
(1, 2), (1, 5), (1, 7),
(2, 2), (2, 5), (2, 7), (2, 8),
(3, 1), (3, 3), (3, 4), (3, 2),
(4, 2), (4, 7), (4, 8),
(5, 1), (5, 3), (5, 4),
(6, 1), (6, 2), (6, 7),
(7, 3), (7, 4),
(8, 2), (8, 6), (8, 7),
(9, 2), (9, 5), (9, 7),
(10, 2), (10, 7), (11, 2), (12, 2);

-- Foto da Wikimedia Commons con licenza aperta (CC0, pubblico dominio, CC BY, CC BY-SA),
-- ritagliate e ridimensionate: autori e licenze nella pagina crediti.php.
-- Se si cambia una foto, aggiornare anche il testo alternativo e la pagina dei crediti.
INSERT INTO foto_annuncio (annuncio_id, file, alt, ordine) VALUES
(1, 'casa-padova.jpg', 'Soggiorno con divano angolare grigio scuro e tavolino basso, rettangolare in legno, con una ciotola e una candela; sullo sfondo una grande finestra è schermata da tende scure', 0),
(2, 'casa-torino.jpg', 'Terrazzo pieno di vasi con piante verdi e fiori rossi e arancioni; sullo sfondo sono presenti palme e tetti di altre case', 0),
(3, 'casa-bellagio.jpg', 'Giardino con grandi alberi dalle foglie verdi, gialle e arancioni accanto a un laghetto; in primo piano un sentiero costeggia l''acqua', 0),
(4, 'casa-bologna.jpg', 'Camera da letto con letto matrimoniale dalla struttura bianca e copriletto grigio a fantasia chiara; ai lati sono presenti comodini e una cassettiera bianchi', 0),
(5, 'casa-lecce.jpg', 'Masseria in pietra chiara con archi e una scala esterna che sale al piano superiore; davanti ci sono un prato e una grande pianta di ulivo', 0),
(6, 'casa-milano.jpg', 'Coniglio marrone e bianco riposa in una cuccia nera dentro una conigliera azzurra a più livelli, con pareti in rete, fieno e beverini', 0),
(7, 'casa-lessinia.jpg', 'Colline erbose della Lessinia sotto un cielo azzurro con una grande nuvola bianca; sulla cresta è presente una piccola baita', 0),
(8, 'casa-firenze.jpg', 'Acquario con numerosi pesci gialli, rosa, arancioni e bianchi che nuotano attorno a grandi foglie verdi', 0),
(9, 'casa-bologna-2.jpg', 'Veranda luminosa con pavimento in legno, scaffali e numerosi vasi di piante e fiori; dalle vetrate si vedono giardini e altre case', 0),
(10, 'casa-padova-2.jpg', 'Sala da pranzo con tavolo rettangolare e sedie in legno; accanto c''è una poltrona scura e dietro il tavolo una finestra affacciata sul verde', 0),
(11, 'casa-torino-2.jpg', 'Cane dal muso grigio e marrone sdraiato su una cuccia imbottita azzurra con un peluche; indossa una pettorina gialla', 0),
(12, 'casa-firenze-2.jpg', 'Pesce rosa acceso con pinne scure nuota davanti a piante acquatiche verde scuro in un acquario', 0);

INSERT INTO animale (id, proprietario_id, specie_id, nome, razza, eta, note, foto, foto_alt) VALUES
(1, 2, 2, 'Luna', 'Europeo', 6, 'Mangia crocchette al mattino e alla sera. Le piace dormire sul davanzale e non ama i rumori forti.', 'animale-luna.jpg', 'Gatta grigia tigrata che dorme acciambellata su un cuscino'),
(2, 3, 1, 'Rocky', 'Meticcio', 4, 'Due passeggiate al giorno, tira un po'' al guinzaglio. Molto affettuoso con le persone.', 'animale-rocky.jpg', 'Cane meticcio nero e marrone seduto su un prato'),
(3, 3, 2, 'Mimì', NULL, 3, 'Indipendente, cerca coccole la sera.', NULL, NULL),
(4, 9, 1, 'Bruno', 'Labrador', 12, 'Anziano, cammina piano. Prende una pastiglia al mattino con il cibo.', 'animale-bruno.jpg', 'Labrador color miele sdraiato sul prato con una palla arancione'),
(5, 9, 1, 'Olga', 'Bassotto', 11, 'Abbaia al postino, poi si calma subito.', NULL, NULL),
(6, 4, 2, 'Pepe', 'Certosino', 2, 'Gioca tantissimo, va tenuto lontano dalle piante del balcone.', 'animale-pepe.jpg', 'Gatto certosino grigio con gli occhi color ambra'),
(7, 6, 1, 'Ada', 'Pastore maremmano', 5, 'Cane da guardia, buona con chi conosce.', NULL, NULL),
(8, 6, 1, 'Zeus', 'Meticcio', 7, 'Ama correre nel cortile.', NULL, NULL),
(9, 6, 8, 'Le galline', NULL, NULL, 'Sei galline: vanno chiuse nel pollaio al tramonto.', NULL, NULL),
(10, 5, 3, 'Nuvola', 'Ariete nano', 3, 'Fieno sempre disponibile e verdura fresca ogni sera.', 'animale-nuvola.jpg', 'Coniglio bianco dalle orecchie pendenti vicino a un altro coniglio'),
(11, 7, 7, 'Stella', 'Haflinger', 14, 'Cavalla tranquilla, fieno mattina e sera.', NULL, NULL),
(12, 7, 7, 'Fulmine', 'Haflinger', 9, 'Più vivace di Stella, controllare l''abbeveratoio.', NULL, NULL),
(13, 8, 5, 'Pesci tropicali', NULL, NULL, 'Acquario da 120 litri: mangime una volta al giorno, temperatura a 25 gradi.', NULL, NULL);

INSERT INTO annuncio_animale (annuncio_id, animale_id) VALUES
(1, 1), (2, 2), (2, 3), (3, 4), (3, 5), (4, 6), (5, 7), (5, 8), (5, 9),
(6, 10), (7, 11), (7, 12), (8, 13), (9, 6), (10, 1), (11, 2), (11, 3), (12, 13);

INSERT INTO prenotazione (id, annuncio_id, ospite_id, messaggio, stato, creata_il) VALUES
-- richieste in attesa sull'inserzione di user: user può confermarne una
(1, 1, 3, 'Ciao Giulia, sarò a Padova per un corso e mi farebbe piacere stare con Luna.', 'in_attesa', NOW() - INTERVAL 2 DAY),
(2, 1, 4, 'Ho due gatti a casa, Luna sarà in buone mani.', 'in_attesa', NOW() - INTERVAL 1 DAY),
-- richieste fatte da user come pet sitter
(3, 3, 2, 'Adoro i cani anziani e ho la patente: posso occuparmi di Bruno e Olga.', 'in_attesa', NOW() - INTERVAL 1 DAY),
(4, 8, 2, 'Ho già curato un acquario, sarei felice di stare a Firenze quella settimana.', 'confermata', NOW() - INTERVAL 15 DAY),
(5, 6, 2, 'Mi piacerebbe conoscere Nuvola.', 'rifiutata', NOW() - INTERVAL 1 DAY),
-- altra inserzione assegnata
(6, 9, 5, 'Sono di passaggio a Bologna per una settimana.', 'confermata', NOW() - INTERVAL 10 DAY),
-- soggiorni conclusi
(7, 10, 6, 'Vengo a Padova per un convegno, posso stare con Luna.', 'confermata', NOW() - INTERVAL 60 DAY),
(8, 11, 2, 'Rocky e Mimì sono adorabili, mi candido volentieri.', 'confermata', NOW() - INTERVAL 50 DAY),
(9, 12, 2, 'Firenze è la mia città preferita, mi occupo io dei pesci.', 'confermata', NOW() - INTERVAL 40 DAY);

INSERT INTO recensione (prenotazione_id, autore_ruolo, voto, testo, creata_il) VALUES
(7, 'host', 5, 'Chiara è stata precisissima: Luna era serena e la casa in ordine. La consiglio a tutti.', NOW() - INTERVAL 30 DAY),
(7, 'ospite', 5, 'Casa accogliente e istruzioni chiare. Luna è una gatta dolcissima.', NOW() - INTERVAL 31 DAY),
(8, 'host', 4, 'Giulia ha seguito tutte le indicazioni e mi ha mandato foto ogni giorno.', NOW() - INTERVAL 16 DAY),
(8, 'ospite', 5, 'Marco è stato disponibile e Rocky è il cane più affettuoso che conosca.', NOW() - INTERVAL 17 DAY),
(9, 'host', 5, 'Acquario perfetto al mio ritorno. Grazie Giulia!', NOW() - INTERVAL 6 DAY);
