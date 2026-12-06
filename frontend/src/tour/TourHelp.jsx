// File: src/tour/TourHelp.jsx
//
// Tombol "Bantuan" di header dashboard + dialog sambutan + daftar kasus umum.
// Dipakai semua role: tiap role hanya memberi `config` (daftar langkah) dan
// `navigate` (cara pindah halaman).

import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { ChevronDown, CircleHelp, ListChecks, Route, MapPin } from "lucide-react";
import { Button } from "@/components/common/Button";
import ConfirmDialog from "@/components/common/ConfirmDialog";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { runTour } from "./engine";
import { hasSeenTour, markTourSeen } from "./storage";

/**
 * config: { role, version, welcome: { title, text }, mainSteps, stepsForPage(page), cases }
 */
export default function TourHelp({ config, userId, activePage, navigate }) {
  const { role, version, mainSteps, stepsForPage, cases, welcome } = config;
  const scope = useMemo(
    () => ({ role, userId, version }),
    [role, userId, version],
  );
  const [welcomeOpen, setWelcomeOpen] = useState(false);
  const [casesOpen, setCasesOpen] = useState(false);
  const tourRef = useRef(null);
  const navigateRef = useRef(navigate);

  useEffect(() => {
    navigateRef.current = navigate;
  }, [navigate]);

  const stopTour = useCallback(() => {
    tourRef.current?.destroy();
    tourRef.current = null;
  }, []);

  const startTour = useCallback(
    async (steps) => {
      stopTour();
      tourRef.current = await runTour({
        steps,
        navigate: (page) => navigateRef.current(page),
        onEnd: () => {
          tourRef.current = null;
        },
      });
    },
    [stopTour],
  );

  // Tawaran otomatis sekali per akun. Tombol Bantuan tetap ada setelahnya.
  useEffect(() => {
    if (hasSeenTour(scope)) return undefined;
    const timer = setTimeout(() => setWelcomeOpen(true), 900);
    return () => clearTimeout(timer);
  }, [scope]);

  useEffect(() => stopTour, [stopTour]);

  const closeWelcome = () => {
    markTourSeen(scope);
    setWelcomeOpen(false);
  };

  const startMain = () => {
    closeWelcome();
    startTour(mainSteps);
  };

  const pageSteps = stepsForPage(activePage);

  return (
    <>
      <DropdownMenu>
        <DropdownMenuTrigger asChild>
          <Button
            variant="ghost"
            size="sm"
            data-tour="help-button"
            aria-label="Bantuan"
            className="gap-1.5"
          >
            <CircleHelp className="size-5" />
            <span className="hidden sm:inline">Bantuan</span>
            <ChevronDown className="hidden size-3.5 sm:inline" />
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" className="w-64">
          <DropdownMenuItem
            className="py-2"
            onSelect={() => setTimeout(() => startTour(mainSteps), 150)}
          >
            <Route className="size-4" />
            Panduan alur kerja
          </DropdownMenuItem>
          <DropdownMenuItem
            className="py-2"
            disabled={pageSteps.length === 0}
            onSelect={() => setTimeout(() => startTour(pageSteps), 150)}
          >
            <MapPin className="size-4" />
            Panduan halaman ini
          </DropdownMenuItem>
          <DropdownMenuItem className="py-2" onSelect={() => setCasesOpen(true)}>
            <ListChecks className="size-4" />
            Kasus yang sering terjadi
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>

      <ConfirmDialog
        open={welcomeOpen}
        onClose={closeWelcome}
        onConfirm={startMain}
        title={welcome.title}
        description={welcome.text}
        confirmLabel="Mulai panduan"
        cancelLabel="Nanti saja"
      />

      <Dialog open={casesOpen} onOpenChange={setCasesOpen}>
        <DialogContent className="sm:max-w-xl">
          <DialogHeader>
            <DialogTitle>Kasus yang sering terjadi</DialogTitle>
            <DialogDescription>
              Ketuk salah satu untuk melihat caranya.
            </DialogDescription>
          </DialogHeader>
          <div className="max-h-[60vh] space-y-2 overflow-y-auto pr-1">
            {cases.map((item) => (
              <details
                key={item.title}
                className="group rounded-lg border border-border bg-card"
              >
                <summary className="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-medium text-foreground marker:hidden [&::-webkit-details-marker]:hidden">
                  {item.title}
                  <ChevronDown className="size-4 shrink-0 text-muted-foreground transition-transform group-open:rotate-180" />
                </summary>
                <p className="whitespace-pre-line border-t border-border px-4 py-3 text-sm leading-relaxed text-foreground">
                  {item.body}
                </p>
              </details>
            ))}
          </div>
        </DialogContent>
      </Dialog>
    </>
  );
}
