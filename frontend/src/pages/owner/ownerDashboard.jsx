// File: src/pages/owner/ownerDashboard.jsx

import { useState } from "react";
import { useNavigate, useSearchParams } from "react-router-dom";
import OwnerDashboardHome from "./OwnerDashboardHome";
import MemberManagement from "./MemberManagement";
import EmployeeManagement from "./EmployeeManagement";
import OwnerLeaderboard from "./OwnerLeaderboard";
import MenuManagement from "./MenuManagement";
import FishTypeManagement from "./FishTypeManagement";
import RentalManagement from "./RentalManagement";
import EventManagement from "./event-management/EventManagement";
import VoucherManagement from "./VoucherManagement";
import FinancialReport from "./FinancialReport";
import Debts from "./Debts";
import ActivityLog from "./ActivityLog";
import Settings from "./Settings";
import { removeToken, getUser, setUser } from "@/utils/tokenManager";
import { useNotification } from "@/hooks/useNotification";
import DashboardLayout from "@/components/layout/DashboardLayout";
import ProfilePage from "@/pages/profile/ProfilePage";
import TourHelp from "@/tour/TourHelp";
import { OWNER_TOUR_CONFIG } from "@/tour/ownerTour";
import {
  LayoutDashboard,
  Users,
  UserCog,
  UtensilsCrossed,
  Fish,
  CalendarDays,
  BarChart3,
  Ticket,
  Trophy,
  Package,
  SlidersHorizontal,
  ActivitySquare,
  ReceiptText,
} from "lucide-react";

const OwnerDashboard = () => {
  const [activeMenu, setActiveMenu] = useState(() => {
    const params = new URLSearchParams(window.location.search);
    return params.get("tab") || "dashboard";
  });
  const { unreadCount } = useNotification();
  const [, setSearchParams] = useSearchParams();
  const navigate = useNavigate();

  const handleLogout = () => {
    removeToken();
    navigate("/login");
  };

  const handleTabChange = (tab) => {
    setActiveMenu(tab);
    setSearchParams({ tab }, { replace: true });
  };

  const ownerNavGroups = [
    {
      items: [{ key: "dashboard", label: "Dashboard", icon: LayoutDashboard }],
    },
    {
      label: "Manajemen Member",
      items: [
        { key: "members", label: "Member", icon: Users },
        { key: "employees", label: "Pegawai", icon: UserCog },
      ],
    },
    {
      label: "Manajemen Produk",
      items: [
        { key: "menus", label: "Menu", icon: UtensilsCrossed },
        { key: "fish-types", label: "Ikan", icon: Fish },
        { key: "rental-items", label: "Alat Rental", icon: Package },
        { key: "events", label: "Event & Informasi", icon: CalendarDays },
      ],
    },
    {
      label: "Operasional & Laporan",
      items: [
        { key: "financial-report", label: "Laporan Keuangan", icon: BarChart3 },
        { key: "debts", label: "Tunggakan", icon: ReceiptText },
        { key: "activity-log", label: "Log Aktivitas", icon: ActivitySquare },
        { key: "vouchers", label: "Voucher", icon: Ticket },
        { key: "leaderboard", label: "Leaderboard", icon: Trophy },
        { key: "settings", label: "Pengaturan", icon: SlidersHorizontal },
      ],
    },
  ];

  const currentUser = getUser();

  return (
    <DashboardLayout
      navGroups={ownerNavGroups}
      activeItem={activeMenu}
      onNavChange={handleTabChange}
      title="Sistem Pemancingan"
      user={{ name: currentUser?.name, role: "Owner" }}
      unreadCount={unreadCount}
      onLogout={handleLogout}
      help={
        <TourHelp
          config={OWNER_TOUR_CONFIG}
          userId={currentUser?.id}
          activePage={activeMenu}
          navigate={handleTabChange}
        />
      }
    >
      {activeMenu === "dashboard" && (
        <OwnerDashboardHome onNavigate={handleTabChange} />
      )}
      {activeMenu === "members" && <MemberManagement />}
      {activeMenu === "employees" && <EmployeeManagement />}
      {activeMenu === "leaderboard" && <OwnerLeaderboard />}
      {activeMenu === "menus" && <MenuManagement />}
      {activeMenu === "fish-types" && <FishTypeManagement />}
      {activeMenu === "rental-items" && <RentalManagement />}
      {activeMenu === "events" && <EventManagement />}
      {activeMenu === "vouchers" && <VoucherManagement />}
      {activeMenu === "financial-report" && <FinancialReport />}
      {activeMenu === "debts" && <Debts />}
      {activeMenu === "activity-log" && <ActivityLog />}
      {activeMenu === "settings" && <Settings />}
      {activeMenu === "profile" && (
        <ProfilePage
          user={currentUser}
          onUserUpdate={(updatedUser) => {
            setUser(updatedUser);
          }}
        />
      )}
    </DashboardLayout>
  );
};

export default OwnerDashboard;
