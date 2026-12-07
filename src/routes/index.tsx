import { contentModules } from "../content/modules";
import PublicContentPage from "../pages/site/PublicContentPage";
import SeoBoundary, { SeoError } from "../seo/SeoBoundary";
import { publicRoutes } from "./publicRoutes";
import { withPageMetadata } from "../seo/withPageMetadata";
import AdminRedirect from "../components/auth/AdminRedirect";
import RequireAuth from "../components/auth/RequireAuth";
import { createBrowserRouter, Navigate } from "react-router";
import MainLayout from "../layouts/MainLayout";

export const Router = createBrowserRouter([
  {
    element: <SeoBoundary />,
    errorElement: <SeoError />,
    HydrateFallback: () => (
      <p className="p-8" role="status">
        Loading…
      </p>
    ),
    children: [
      { path: "/admin", element: <AdminRedirect /> },
      { path: "/dashboard", element: <AdminRedirect /> },
      {
        path: "/site-admin/login",
        lazy: async () => ({
          Component: (await import("../pages/auth/LoginPage")).default,
        }),
      },
      {
        path: "/site-admin/forgot-password",
        lazy: async () => ({
          Component: (await import("../pages/auth/ForgotPasswordPage")).default,
        }),
      },
      {
        path: "/site-admin/reset-password",
        lazy: async () => ({
          Component: (await import("../pages/auth/ResetPasswordPage")).default,
        }),
      },
      {
        path: "/",
        element: <MainLayout />,
        children: withPageMetadata([
          ...publicRoutes,
          ...contentModules.flatMap((module) => [
            { path: module.path, element: <PublicContentPage /> },
            { path: `${module.path}/:slug`, element: <PublicContentPage /> },
          ]),
        ]),
      },
      {
        element: <RequireAuth />,
        HydrateFallback: () => (
          <p role="status" className="p-8 text-sm text-gray-500">
            Loading dashboard…
          </p>
        ),
        children: [
          {
            path: "/site-admin",
            lazy: async () => ({
              Component: (await import("../layouts/AdminDashboardLayout"))
                .default,
            }),
            children: [
              {
                index: true,
                lazy: async () => ({
                  Component: (await import("../pages/admin/AdminDashboard"))
                    .default,
                }),
              },
              {
                path: "seo",
                lazy: async () => ({
                  Component: (await import("../pages/admin/AdminSeo")).default,
                }),
              },
              {
                path: "activity",
                lazy: async () => ({
                  Component: (await import("../pages/admin/AdminActivity"))
                    .default,
                }),
              },
              ...contentModules.flatMap(({ id: kind }) => [
                {
                  path: kind,
                  lazy: async () => ({
                    Component: (await import("../pages/admin/AdminContent"))
                      .default,
                  }),
                },
                {
                  path: `${kind}/new`,
                  lazy: async () => ({
                    Component: (await import("../pages/admin/AdminContent"))
                      .default,
                  }),
                },
                {
                  path: `${kind}/:id/edit`,
                  lazy: async () => ({
                    Component: (await import("../pages/admin/AdminContent"))
                      .default,
                  }),
                },
                {
                  path: `${kind}/:id/preview`,
                  lazy: async () => ({
                    Component: (await import("../pages/admin/AdminContent"))
                      .default,
                  }),
                },
              ]),
              {
                path: "media",
                lazy: async () => ({
                  Component: (await import("../pages/admin/AdminMedia"))
                    .default,
                }),
              },
              {
                path: "pages",
                lazy: async () => ({
                  Component: (await import("../pages/admin/AdminPages"))
                    .default,
                }),
              },
              {
                path: "users",
                lazy: async () => ({
                  Component: (await import("../pages/admin/AdminUsers"))
                    .default,
                }),
              },
              {
                path: "newsletters",
                lazy: async () => ({
                  Component: (await import("../pages/admin/AdminNewsletters"))
                    .default,
                }),
              },
              {
                path: "contacts",
                lazy: async () => ({
                  Component: (await import("../pages/admin/AdminContacts"))
                    .default,
                }),
              },
              {
                path: "settings",
                lazy: async () => ({
                  Component: (await import("../pages/admin/AdminSettings"))
                    .default,
                }),
              },
              {
                path: "profile",
                lazy: async () => ({
                  Component: (await import("../pages/admin/AdminProfile"))
                    .default,
                }),
              },
              { path: "*", element: <Navigate to="/site-admin" replace /> },
            ],
          },
        ],
      },
    ],
  },
]);
