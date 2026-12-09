<main id="main-content">
    <style>
        .help ul, .help ol {
            margin-block-end: 1rem;
            padding-inline-start: 1rem;
        }
    </style>
    <section class="grid grid-3-1 center-block">
        <article class="help>">
            <header>
                <h1>
                    Hotel Ponte Sisto<br />
                    <small>Guida all'Uso del CMS per i Display</small>
                </h1>
            </header>
            <div>
                <p>
                Il CMS permette di preparare e aggiornare i contenuti da mostrare sui pannelli dell’hotel: sale riunioni, avvisi, gallery, meteo e orologi.
                </p>
                <p>
                I contenuti si gestiscono nel CMS; la composizione del pannello si gestisce in HikCentral FocSign. In FocSign si scelgono la griglia, gli spazi disponibili e gli indirizzi dei componenti da visualizzare.
                </p>

                <h2>1. Accesso e Password</h2>
                <p>Aprire <a href="https://display.hps.lvl73.it">display.hps.lvl73.it</a> e accedere con le credenziali ricevute. Le funzioni disponibili dipendono dai permessi assegnati all’account.</p>
                <p>Se si dimentica la password:</p>
                <ol>
                    <li>Dalla pagina di accesso scegliere la funzione di recupero password.</li>
                    <li>Inserire l’indirizzo email associato al proprio account.</li>
                    <li>Aprire l’email ricevuta e seguire il collegamento per impostare una nuova password.</li>
                    <li> Il messaggio di conferma della richiesta non indica se l’indirizzo è registrato. Se l’email non arriva, controllare anche la cartella spam e verificare di aver usato l’indirizzo corretto. Se il collegamento è scaduto, richiedere un nuovo recupero.</li>
                </ol>
                <p>Non condividere le credenziali. Al termine del lavoro, soprattutto su computer condivisi, effettuare il logout.</p>

                <h2>2. Collegare i contenuti al pannello</h2>
                <p>Nella sezione dedicata ai contenuti per il display sono disponibili gli indirizzi dei componenti.</p>
                <ol>
                    <li>Individuare il componente desiderato.</li>
                    <li>Utilizzare il pulsante per copiarne l’indirizzo.</li>
                    <li>In FocSign, inserire l’indirizzo nel riquadro destinato al contenuto web.</li>
                    <li>Salvare e pubblicare la composizione secondo la procedura di FocSign.</li>
                </ol>
                <p>Una volta inserito un indirizzo, <strong>non occorre copiarlo di nuovo quando si modifica il contenuto</strong>. Le viste aperte controllano periodicamente gli aggiornamenti, indicativamente ogni minuto. Il pannello deve mantenere la connessione a Internet.</p>
                <p>I componenti si adattano alle dimensioni del riquadro. Dopo aver modificato una griglia, verificare sul pannello che testi e immagini siano leggibili: un riquadro molto piccolo può richiedere contenuti più brevi.</p>

                <h2>3. Sale riunioni ed eventi</h2>
                <p>Sono predisposte tre sale: Vivaldi, Alfa e Omega. Per aggiornare un evento, aprire la sala corrispondente, compilare i campi disponibili e salvare.</p>
                <p>È possibile gestire titolo, descrizione, data e orari dell’evento. La descrizione è facoltativa. Per evidenziare parti del testo si possono utilizzare i comandi di formattazione disponibili; i marcatori <strong>*testo*</strong> e <em>_testo_</em> corrispondono rispettivamente a grassetto e corsivo.</p>
                <p>Sono disponibili due modalità di visualizzazione:</p>
                <ul>
                    <li><strong>Sala singola</strong>: un indirizzo dedicato a ciascuna sala.</li>
                    <li><strong>Vista aggregata</strong>: un unico componente con le sale abilitate, nell’ordine scelto nel CMS.</li>
                </ul>
                <p>Lo switch di visibilità delle sale controlla la presenza nella <strong>vista aggregata</strong>. Non rimuove da FocSign un componente dedicato alla sala singola. Per sostituire o togliere quest’ultimo bisogna intervenire nella composizione del pannello.</p>
                <p>Prima di ogni evento, controllare i dati pubblicati. Al termine, aggiornare o rimuovere le informazioni superate e verificare quali sale siano abilitate nella vista aggregata.</p>


                <h2>4. Avviso generale</h2>
                <p>L’avviso generale contiene un titolo e un testo, aggiornabili dal CMS. È adatto a comunicazioni di servizio e informazioni temporanee.</p>
                <p>Scrivere messaggi brevi, utilizzare la formattazione per evidenziare le informazioni essenziali e salvare. Per decidere se mostrare l’avviso sul pannello, aggiungere o rimuovere il suo componente in FocSign.</p>
                <h2>5. Gallery di immagini</h2>
                <p>La gallery mostra in sequenza le immagini abilitate, con un’animazione di passaggio e una barra che indica il tempo rimanente della slide.</p>
                <p>Dal CMS è possibile caricare immagini, modificarne l’ordine, attivarle o nasconderle e scegliere la durata di visualizzazione. La durata impostata si applica alle slide della gallery.</p>
                <p><strong>Lo switch di visibilità delle immagini salva automaticamente il cambio di stato.</strong> Un’immagine nascosta resta disponibile nel CMS e può essere riattivata in seguito, senza caricarla nuovamente. L’aspetto in scala di grigi nel backend aiuta a riconoscere le immagini nascoste.</p>
                <h3>Formati e preparazione delle immagini</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Caratteristica</th>
                            <th>Indicazione</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Formati di caricamento</td>
                            <td>JPG/JPEG, PNG, WebP</td>
                        </tr>
                        <tr>
                            <td>Proporzioni previste</td>
                            <td>A4 verticale oppure A4 orizzontale</td>
                        </tr>
                        <tr>
                            <td>Layout</td>
                            <td>Un’unica scelta per tutta la gallery: portrait o landscape</td>
                        </tr>
                        <tr>
                            <td>Risoluzione</td>
                            <td>Per il layout verticale, almeno 1080 pixel di larghezza sono consigliati per una buona resa sul pannello Full HD</td>
                        </tr>
                        <tr>
                            <td>Peso</td>
                            <td>Preferire file di pochi MB; un’immagine molto pesante non garantisce una resa migliore</td>
                        </tr>
                    </tbody>
                </table>

                <p>Il formato A4 indica le <strong>proporzioni</strong>, non la dimensione fisica di stampa. Non è necessario impostare una risoluzione di stampa di 300 dpi: per il display contano le dimensioni in pixel e la leggibilità del contenuto.</p>
                <p>Il sistema conserva l’originale e genera automaticamente una copia WebP ottimizzata per il pannello, con qualità 92 e dimensioni massime di <strong>1080 × 1760 pixel</strong>, mantenendo le proporzioni. Non occorre convertire manualmente i file in WebP.</p>
                <p>Per un volantino A4 verticale, la copia ottimizzata misura circa <strong>1080 × 1528 pixel</strong>. Immagini piccole non acquistano dettaglio con la conversione: utilizzare sempre un originale nitido.</p>

                <h3>Orientamento e spazio disponibile</h3>
                <p>Scegliere nelle impostazioni della gallery il layout coerente con le immagini caricate:</p>
                <ul>
                    <li><strong>Portrait</strong>: volantini A4 verticali.</li>
                    <li><strong>Landscape</strong>: volantini A4 orizzontali.</li>
                </ul>
                <p>Usare immagini con lo stesso orientamento all’interno della gallery. La presenza di immagini miste va corretta sostituendo i file non coerenti con il layout scelto. Il cambio di layout non ruota automaticamente il contenuto dei volantini.</p>
                <p>Le immagini vengono adattate allo spazio disponibile mantenendo le proporzioni, senza deformazioni o ritagli. Se il riquadro di FocSign è più basso, appariranno più piccole. Verificare sempre sul pannello la leggibilità dei testi, soprattutto quando si utilizzano più riquadri nella stessa schermata.</p>

                <h2>6. Meteo di Roma</h2>
                <p>Il meteo funziona automaticamente e non richiede inserimenti quotidiani. Mostra la temperatura dell’ultima rilevazione disponibile, le previsioni delle prossime otto ore e una sintesi dei due giorni successivi.</p>
                <ul>
                    <li>I dati vengono richiesti al servizio meteo ogni quattro ore e conservati sul server.</li>
                    <li>La fascia delle prossime ore scorre automaticamente al passaggio dell’ora, utilizzando le previsioni già disponibili.</li>
                    <li>La temperatura principale deriva dall’ultima rilevazione ricevuta: non è una misura aggiornata in tempo reale a ogni minuto.</li>
                    <li>Per i giorni successivi, la temperatura di sintesi è la media giornaliera; minima e massima sono indicate separatamente.</li>
                    <li>Lo sfondo passa automaticamente da giorno a notte in base agli orari di alba e tramonto di Roma.</li>
                </ul>
                <p>Ricaricare la pagina non forza una nuova richiesta al fornitore meteo. Se il servizio esterno è temporaneamente indisponibile, il sistema conserva l’ultima previsione valida, che può quindi risultare meno recente. Se il problema persiste, contattare l’assistenza.</p>

                <h2>7. Orologi internazionali</h2>
                <p>È possibile configurare fino a <strong>sei orologi</strong>. Per ciascuno scegliere la label, il fuso orario e la skin analogica, rotonda o quadrata. Le due skin possono essere utilizzate insieme.</p>
                <p>Abilitare gli orologi desiderati e impostarne l’ordine di visualizzazione. La disposizione si adatta al riquadro, con un massimo di tre orologi per riga.</p>
                <p>Le lancette si aggiornano a ogni scatto del minuto. I fusi orari gestiscono automaticamente l’ora legale dove prevista: scegliere il fuso geografico appropriato, anziché compensare manualmente l’orario. L’ora del dispositivo che visualizza la pagina deve essere corretta.</p>
                <h2>8. Se qualcosa non funziona</h2>
                <table>
                    <thead>
                    <tr>
                        <th>Problema</th>
                        <th>Controllo da Effettuare</th>
                    </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Una modifica non compare</td>
                            <td>Verificare il salvataggio, attendere circa un minuto e controllare la connessione del pannello</td>
                        </tr>
                        <tr>
                            <td>Una sala non appare nella vista aggregata</td>
                            <td>Controllare lo switch di visibilità e l’ordine delle sale</td>
                        </tr>
                        <tr>
                            <td>Un’immagine non viene mostrata</td>
                            <td>Controllare che sia abilitata nella gallery</td>
                        </tr>
                        <tr>
                            <td>Un’immagine non si carica</td>
                            <td>Verificare che sia JPEG, PNG o WebP, controllare il peso e leggere il messaggio di errore</td>
                        </tr>
                        <tr>
                            <td>Testi o volantini sono troppo piccoli</td>
                            <td>Verificare dimensioni del riquadro, orientamento e quantità di contenuto</td>
                        </tr>
                        <tr>
                            <td>Il meteo sembra poco recente</td>
                            <td>Considerare l’aggiornamento ogni quattro ore; segnalare eventuali anomalie persistenti</td>
                        </tr>
                        <tr>
                            <td>L’email di recupero non arriva</td>
                            <td>Controllare spam e indirizzo associato all’account</td>
                        </tr>
                    </tbody>
                </table>

                <p>Per richiedere assistenza, indicare:</p>
                <ol>
                    <li>il componente interessato</li>
                    <li>l’orario del problema</li>
                    <li>il messaggio visualizzato.</li>
                </ol>
                <p>Se possibile, allegare una schermata senza includere password o collegamenti di recupero.</p>
                <p>&Egrave; possibile verificare le impostazioni del pannello montando una webview che punti alla URL <a href="/display/debug" target="_blank">/display/debug</a>.</p>
            </div>
        </article>
    </section>
</main>

